<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, username, bio, avatar_path, password_hash, is_active, created_at, last_login_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function find_user_by_username(string $username): ?array
{
    $stmt = db()->prepare('SELECT id, username, bio, avatar_path, password_hash, is_active, created_at, last_login_at FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function current_user(): ?array
{
    secure_session_start();
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return null;
    }
    $user = find_user_by_id((int) $id);
    if (!$user || (int) $user['is_active'] !== 1) {
        logout_user();
        return null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $next = $_SERVER['REQUEST_URI'] ?? '/index.php';
        redirect('/login.php?next=' . urlencode(is_string($next) ? $next : '/index.php'));
    }
    return $user;
}

function login_user(int $userId): void
{
    secure_session_start();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['auth_time'] = time();
    $_SESSION['just_logged_in'] = true;
}

function logout_user(): void
{
    secure_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function sanitize_next(?string $next): string
{
    if (!is_string($next) || $next === '') {
        return '/index.php';
    }
    if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
        return '/index.php';
    }
    if (preg_match('/[\r\n]/', $next)) {
        return '/index.php';
    }
    return $next;
}
