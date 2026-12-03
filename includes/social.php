<?php

declare(strict_types=1);

/**
 * Relaciones sociales y contadores compartidos por blog y chat.
 */

function are_friends(PDO $db, int $a, int $b): bool
{
    if ($a <= 0 || $b <= 0 || $a === $b) {
        return false;
    }

    $stmt = $db->prepare(
        "SELECT 1 FROM friend_requests
         WHERE status = 'accepted'
           AND ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?))
         LIMIT 1"
    );
    $stmt->execute([$a, $b, $b, $a]);

    return (bool) $stmt->fetchColumn();
}

function unread_message_count(PDO $db, int $uid): int
{
    if ($uid <= 0 || !db_table_exists($db, 'private_messages')) {
        return 0;
    }

    $stmt = $db->prepare('SELECT COUNT(*) FROM private_messages WHERE recipient_id = ? AND read_at IS NULL');
    $stmt->execute([$uid]);

    return (int) $stmt->fetchColumn();
}
