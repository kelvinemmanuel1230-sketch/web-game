<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/media.php';

$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0 || !db_table_exists(db(), 'post_images')) {
    http_response_code(404);
    exit;
}

$stmt = db()->prepare(
    'SELECT pi.file_name, pi.mime
     FROM post_images pi
     JOIN posts p ON p.id = pi.post_id
     JOIN users u ON u.id = p.user_id
     WHERE pi.id = ? AND u.is_active = 1
     LIMIT 1'
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row || !post_image_is_allowed_mime((string) $row['mime'])) {
    http_response_code(404);
    exit;
}

$path = post_image_storage_path((string) $row['file_name']);
if ($path === null) {
    http_response_code(404);
    exit;
}

$mime = (string) $row['mime'];
$extension = post_image_mime_map()[$mime] ?? 'bin';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: inline; filename="post-image-' . $id . '.' . $extension . '"');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
    exit;
}

readfile($path);
