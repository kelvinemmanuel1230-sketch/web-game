<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
secure_session_start();
$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(404); exit; }
$stmt = db()->prepare('SELECT avatar_path FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || empty($row['avatar_path'])) { http_response_code(404); exit; }
$path = basename((string)$row['avatar_path']);
$full = realpath(__DIR__ . '/storage/uploads/avatars/' . $path);
$dir = realpath(__DIR__ . '/storage/uploads/avatars');
if ($full === false || $dir === false || !str_starts_with($full, $dir . DIRECTORY_SEPARATOR) || !is_file($full)) { http_response_code(404); exit; }
$mime = mime_content_type($full) ?: 'application/octet-stream';
$allowed = ['image/jpeg','image/png','image/webp'];
if (!in_array($mime, $allowed, true)) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Length: ' . (string)filesize($full));
readfile($full);
