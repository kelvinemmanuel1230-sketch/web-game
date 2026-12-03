<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/chat.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function chat_json(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = current_user();
if (!$user) {
    chat_json(['error' => 'No autenticado.'], 401);
}

$uid = (int) $user['id'];
$db = db();
$action = (string) ($_GET['action'] ?? 'conversations');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if ($action === 'conversations') {
        $out = [];
        foreach (chat_conversation_summaries($db, $uid) as $friend) {
            $out[] = [
                'id' => (int) $friend['id'],
                'username' => (string) $friend['username'],
                'avatar_url' => chat_avatar_url($friend),
                'last_body' => $friend['last_body'] !== null ? mb_substr((string) $friend['last_body'], 0, 120) : null,
                'last_time' => chat_time_label($friend['last_at'] !== null ? (string) $friend['last_at'] : null),
                'unread' => (int) $friend['unread'],
            ];
        }

        chat_json(['conversations' => $out, 'unread' => unread_message_count($db, $uid)]);
    }

    if ($action === 'thread') {
        $friendId = isset($_GET['friend']) && ctype_digit((string) $_GET['friend']) ? (int) $_GET['friend'] : 0;
        $after = isset($_GET['after']) && ctype_digit((string) $_GET['after']) ? (int) $_GET['after'] : 0;
        $friend = chat_peer($db, $friendId);

        if (!$friend || !are_friends($db, $uid, $friendId)) {
            chat_json(['error' => 'Conversación no disponible.'], 403);
        }

        $rows = chat_thread($db, $uid, $friendId, $after, $after > 0 ? 100 : 50);
        chat_mark_read($db, $uid, $friendId);

        chat_json([
            'friend' => [
                'id' => (int) $friend['id'],
                'username' => (string) $friend['username'],
                'avatar_url' => chat_avatar_url($friend),
            ],
            'messages' => array_map(static fn (array $row): array => chat_message_payload($row, $uid), $rows),
            'last_id' => (int) ($rows !== [] ? $rows[array_key_last($rows)]['id'] : $after),
            'unread' => unread_message_count($db, $uid),
        ]);
    }

    if ($action === 'unread') {
        chat_json(['unread' => unread_message_count($db, $uid)]);
    }

    chat_json(['error' => 'Acción no válida.'], 400);
}

if ($method !== 'POST') {
    chat_json(['error' => 'Método no permitido.'], 405);
}

$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf(is_string($token) ? $token : null)) {
    chat_json(['error' => 'Solicitud inválida.'], 403);
}

if (!db_table_exists($db, 'private_messages')) {
    chat_json(['error' => 'La mensajería todavía no está disponible.'], 503);
}

if ($action === 'send') {
    $friendId = isset($_POST['friend']) && ctype_digit((string) $_POST['friend']) ? (int) $_POST['friend'] : 0;
    $body = trim((string) ($_POST['body'] ?? ''));

    if ($friendId <= 0 || !chat_peer($db, $friendId) || !are_friends($db, $uid, $friendId)) {
        chat_json(['error' => 'Solo puedes escribir a tus amigos.'], 403);
    }
    if ($body === '' || mb_strlen($body) > 2000) {
        chat_json(['error' => 'El mensaje debe tener entre 1 y 2000 caracteres.'], 422);
    }
    if (chat_is_rate_limited($db, $uid)) {
        chat_json(['error' => 'Estás enviando mensajes demasiado rápido. Espera un momento.'], 429);
    }

    $message = chat_insert_message($db, $uid, $friendId, $body);
    if ($message === []) {
        chat_json(['error' => 'No se pudo enviar el mensaje.'], 500);
    }

    chat_json(['message' => chat_message_payload($message, $uid)]);
}

if ($action === 'read') {
    $friendId = isset($_POST['friend']) && ctype_digit((string) $_POST['friend']) ? (int) $_POST['friend'] : 0;
    if ($friendId <= 0 || !are_friends($db, $uid, $friendId)) {
        chat_json(['error' => 'Conversación no disponible.'], 403);
    }

    chat_mark_read($db, $uid, $friendId);
    chat_json(['ok' => true, 'unread' => unread_message_count($db, $uid)]);
}

chat_json(['error' => 'Acción no válida.'], 400);
