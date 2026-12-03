<?php

declare(strict_types=1);

/**
 * Consultas y formato del feed público del blog.
 */

/** @return array{posts: array<int, array<string, mixed>>, hasMore: bool, nextBefore: int} */
function blog_feed(PDO $db, int $before = 0, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));

    $sql = "SELECT p.id, p.body, p.created_at, u.id AS uid, u.username, u.avatar_path
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE u.is_active = 1";
    $params = [];

    if ($before > 0) {
        $sql .= ' AND p.id < ?';
        $params[] = $before;
    }

    $sql .= ' ORDER BY p.id DESC LIMIT ' . ($limit + 1);

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();

    $hasMore = count($posts) > $limit;
    if ($hasMore) {
        array_pop($posts);
    }

    $images = blog_images_for_posts($db, array_map(static fn (array $p): int => (int) $p['id'], $posts));
    foreach ($posts as &$post) {
        $post['images'] = $images[(int) $post['id']] ?? [];
    }
    unset($post);

    $nextBefore = $posts !== [] ? (int) $posts[array_key_last($posts)]['id'] : 0;

    return ['posts' => $posts, 'hasMore' => $hasMore, 'nextBefore' => $nextBefore];
}

/**
 * @param array<int, int> $postIds
 * @return array<int, array<int, array<string, mixed>>>
 */
function blog_images_for_posts(PDO $db, array $postIds): array
{
    $postIds = array_values(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0));
    if ($postIds === [] || !db_table_exists($db, 'post_images')) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($postIds), '?'));
    $stmt = $db->prepare(
        "SELECT id, post_id, file_name, mime, width, height, is_animated, alt_text, sort_order
         FROM post_images
         WHERE post_id IN ($placeholders)
         ORDER BY post_id, sort_order, id"
    );
    $stmt->execute($postIds);

    $grouped = [];
    foreach ($stmt->fetchAll() as $image) {
        $grouped[(int) $image['post_id']][] = $image;
    }

    return $grouped;
}

/** @return array{label: string, iso: string, full: string} */
function blog_relative_time(string $datetime): array
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return ['label' => $datetime, 'iso' => $datetime, 'full' => $datetime];
    }

    $diff = time() - $timestamp;
    if ($diff < 60) {
        $label = 'ahora';
    } elseif ($diff < 3600) {
        $label = 'hace ' . max(1, (int) floor($diff / 60)) . ' min';
    } elseif ($diff < 86400) {
        $label = 'hace ' . max(1, (int) floor($diff / 3600)) . ' h';
    } elseif ($diff < 604800) {
        $label = 'hace ' . max(1, (int) floor($diff / 86400)) . ' d';
    } else {
        $label = date('d/m/Y', $timestamp);
    }

    return [
        'label' => $label,
        'iso' => date('c', $timestamp),
        'full' => date('d/m/Y H:i', $timestamp),
    ];
}
