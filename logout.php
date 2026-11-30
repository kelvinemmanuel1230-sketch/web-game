<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

secure_session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $user = current_user();
    if ($user) {
        $stmt = db()->prepare('UPDATE game_access_tokens SET revoked_at = NOW() WHERE user_id = ? AND session_id = ? AND revoked_at IS NULL');
        $stmt->execute([(int) $user['id'], session_id()]);
    }
}

logout_user();
redirect('/index.php');
