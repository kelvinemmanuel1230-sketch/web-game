<?php

declare(strict_types=1);

/**
 * Consultas compartidas por la ventana de chat, la API y la vista de respaldo.
 */

/** @return array<int, array<string, mixed>> */
function chat_friends(PDO $db, int $uid): array
{
    $stmt = $db->prepare(
        "SELECT u.id, u.username, u.avatar_path
         FROM friend_requests fr
         JOIN users u ON u.id = CASE WHEN fr.requester_id = ? THEN fr.addressee_id ELSE fr.requester_id END
         WHERE fr.status = 'accepted'
           AND (fr.requester_id = ? OR fr.addressee_id = ?)
           AND u.is_active = 1
         ORDER BY u.username"
    );
    $stmt->execute([$uid, $uid, $uid]);

    return $stmt->fetchAll();
}

/** @return array<int, array<string, mixed>> */
function chat_conversation_summaries(PDO $db, int $uid): array
{
    if (!db_table_exists($db, 'private_messages')) {
        return [];
    }

    $friends = chat_friends($db, $uid);
    if ($friends === []) {
        return [];
    }

    $lastMessage = $db->prepare(
        'SELECT body, created_at
         FROM private_messages
         WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
         ORDER BY id DESC LIMIT 1'
    );
    $unread = $db->prepare(
        'SELECT COUNT(*) FROM private_messages WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL'
    );

    foreach ($friends as &$friend) {
        $friendId = (int) $friend['id'];
        $friend['avatar_url'] = chat_avatar_url($friend);
        $friend['last_body'] = null;
        $friend['last_at'] = null;
        $friend['unread'] = 0;

        $lastMessage->execute([$uid, $friendId, $friendId, $uid]);
        $last = $lastMessage->fetch();
        if ($last) {
            $friend['last_body'] = (string) $last['body'];
            $friend['last_at'] = (string) $last['created_at'];
        }

        $unread->execute([$friendId, $uid]);
        $friend['unread'] = (int) $unread->fetchColumn();
    }
    unset($friend);

    return $friends;
}

/** @return array<string, mixed>|null */
function chat_peer(PDO $db, int $peerId): ?array
{
    if ($peerId <= 0) {
        return null;
    }

    $stmt = $db->prepare('SELECT id, username, avatar_path FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$peerId]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/** @return array<int, array<string, mixed>> */
function chat_thread(PDO $db, int $uid, int $friendId, int $after = 0, int $limit = 100): array
{
    $limit = max(1, min(200, $limit));

    if (!db_table_exists($db, 'private_messages')) {
        return [];
    }

    if ($after > 0) {
        $stmt = $db->prepare(
            "SELECT id, sender_id, recipient_id, body, created_at, read_at
             FROM private_messages
             WHERE ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
               AND id > ?
             ORDER BY id ASC
             LIMIT $limit"
        );
        $stmt->execute([$uid, $friendId, $friendId, $uid, $after]);

        return $stmt->fetchAll();
    }

    $stmt = $db->prepare(
        "SELECT id, sender_id, recipient_id, body, created_at, read_at
         FROM private_messages
         WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
         ORDER BY id DESC
         LIMIT $limit"
    );
    $stmt->execute([$uid, $friendId, $friendId, $uid]);
    $rows = $stmt->fetchAll();

    return array_reverse($rows);
}

function chat_mark_read(PDO $db, int $uid, int $friendId): void
{
    if (!db_table_exists($db, 'private_messages')) {
        return;
    }

    $stmt = $db->prepare(
        'UPDATE private_messages SET read_at = NOW()
         WHERE sender_id = ? AND recipient_id = ? AND read_at IS NULL'
    );
    $stmt->execute([$friendId, $uid]);
}

/** @return array<string, mixed> */
function chat_insert_message(PDO $db, int $senderId, int $recipientId, string $body): array
{
    if (!db_table_exists($db, 'private_messages')) {
        return [];
    }

    $stmt = $db->prepare('INSERT INTO private_messages (sender_id, recipient_id, body) VALUES (?, ?, ?)');
    $stmt->execute([$senderId, $recipientId, $body]);

    $id = (int) $db->lastInsertId();
    $select = $db->prepare(
        'SELECT id, sender_id, recipient_id, body, created_at, read_at FROM private_messages WHERE id = ? LIMIT 1'
    );
    $select->execute([$id]);

    return $select->fetch() ?: [];
}

function chat_is_rate_limited(PDO $db, int $uid, int $maxPerMinute = 20): bool
{
    if (!db_table_exists($db, 'private_messages')) {
        return false;
    }

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM private_messages
         WHERE sender_id = ? AND created_at > (NOW() - INTERVAL 1 MINUTE)'
    );
    $stmt->execute([$uid]);

    return (int) $stmt->fetchColumn() >= $maxPerMinute;
}

/** @param array<string, mixed> $row @return array<string, mixed> */
function chat_message_payload(array $row, int $uid): array
{
    $timestamp = strtotime((string) ($row['created_at'] ?? '')) ?: time();

    return [
        'id' => (int) ($row['id'] ?? 0),
        'body' => (string) ($row['body'] ?? ''),
        'mine' => (int) ($row['sender_id'] ?? 0) === $uid,
        'time' => date('H:i', $timestamp),
        'date' => date('d/m/Y', $timestamp),
        'created_at' => date('c', $timestamp),
    ];
}

function chat_time_label(?string $datetime): ?string
{
    if ($datetime === null || $datetime === '') {
        return null;
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return null;
    }

    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'ahora';
    }
    if ($diff < 86400) {
        return date('H:i', $timestamp);
    }
    if ($diff < 604800) {
        return date('D H:i', $timestamp);
    }

    return date('d/m/Y', $timestamp);
}

/** @param array<string, mixed> $friend */
function chat_avatar_url(array $friend): string
{
    $avatar = (string) ($friend['avatar_path'] ?? '');
    $id = (int) ($friend['id'] ?? 0);

    return $avatar !== '' ? 'avatar.php?id=' . $id : 'media/img/icon.webp';
}
