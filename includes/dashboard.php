<?php

declare(strict_types=1);

/**
 * Datos que alimentan la pantalla "Mi inicio".
 * Consultas separadas de la lógica del blog para no alterar su comportamiento.
 */
function dashboard_summary(PDO $db, int $userId): array
{
    $pending = $db->prepare("SELECT COUNT(*) FROM friend_requests WHERE addressee_id = ? AND status = 'pending'");
    $pending->execute([$userId]);

    $friends = $db->prepare("SELECT COUNT(*) FROM friend_requests WHERE status = 'accepted' AND (requester_id = ? OR addressee_id = ?)");
    $friends->execute([$userId, $userId]);

    $posts = $db->prepare(
        "SELECT p.id, p.body, p.created_at, u.id AS uid, u.username, u.avatar_path
         FROM posts p JOIN users u ON u.id = p.user_id
         WHERE p.user_id = ? OR p.user_id IN (
           SELECT CASE WHEN requester_id = ? THEN addressee_id ELSE requester_id END
           FROM friend_requests WHERE status = 'accepted' AND (requester_id = ? OR addressee_id = ?)
         )
         ORDER BY p.created_at DESC LIMIT 3"
    );
    $posts->execute([$userId, $userId, $userId, $userId]);

    $lastGame = $db->prepare('SELECT MAX(created_at) FROM game_access_tokens WHERE user_id = ?');
    $lastGame->execute([$userId]);
    $lastGameAt = $lastGame->fetchColumn();

    return [
        'pending_requests' => (int) $pending->fetchColumn(),
        'friends' => (int) $friends->fetchColumn(),
        'posts' => $posts->fetchAll(),
        'last_game_at' => is_string($lastGameAt) && $lastGameAt !== '' ? $lastGameAt : null,
    ];
}

function dashboard_format_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable $e) {
        return e($value);
    }
    return e($date->format('d/m/Y · H:i'));
}
