<?php

declare(strict_types=1);

/**
 * Router para servidor embebido de PHP:
 *   php -S localhost:8080 router.php
 *
 * Bloquea acceso directo a rutas sensibles y deja pasar assets públicos.
 */

function router_redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($uriPath) ? urldecode($uriPath) : '/';
$path = '/' . ltrim($path, '/');

$blockedPrefixes = [
    '/config/',
    '/includes/',
    '/sql/',
    '/storage/',
    '/.git/',
    '/.opencode/',
];

$blockedExact = [
    '/.gitignore',
    '/router.php',
    '/config.php',
];

foreach ($blockedExact as $blocked) {
    if ($path === $blocked) {
        http_response_code(404);
        exit('Not Found');
    }
}

foreach ($blockedPrefixes as $prefix) {
    if ($path === $prefix || str_starts_with($path, $prefix)) {
        http_response_code(404);
        exit('Not Found');
    }
}

// Bloquear acceso directo al export del juego; solo gate.php puede servirlo.
if (str_starts_with($path, '/game/Scarf Rise ')) {
    http_response_code(404);
    exit('Not Found');
}

$fullPath = __DIR__ . $path;
if ($path !== '/' && is_file($fullPath)) {
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $publicExt = [
        'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico',
        'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp3', 'wav', 'ogg', 'mp4', 'webm', 'txt',
        'wasm', 'pck',
    ];

    // Los assets del juego no son públicos directos, pero por si quedan fuera de storage.
    if (str_starts_with($path, '/game/') && $path !== '/game/gate.php') {
        if ($path === '/game/vista-juego.html') {
            router_redirect('/play.php');
        }
        http_response_code(404);
        exit('Not Found');
    }

    if (in_array($ext, $publicExt, true)) {
        return false; // dejar que el servidor embebido lo sirva
    }

    // Archivos PHP u otros no públicos: no servir directamente salvo entrypoints permitidos.
    if ($ext === 'php') {
        $allowedPhp = [
            '/index.php', '/login.php', '/logout.php', '/play.php', '/game/gate.php',
            '/dashboard.php', '/blog.php', '/profile.php', '/contact.php', '/avatar.php',
            '/post_image.php', '/chat.php', '/chat_api.php',
        ];
        if (in_array($path, $allowedPhp, true)) {
            require $fullPath;
            return true;
        }
    }

    http_response_code(404);
    exit('Not Found');
}

if ($path === '/' || $path === '/index.php' || $path === '/index.html') {
    require __DIR__ . '/index.php';
    return true;
}

if ($path === '/game/vista-juego.html') {
    router_redirect('/play.php');
}

$entry = __DIR__ . $path;
if (is_file($entry) && pathinfo($entry, PATHINFO_EXTENSION) === 'php') {
    $allowedPhp = [
        '/index.php', '/login.php', '/logout.php', '/play.php', '/game/gate.php',
        '/dashboard.php', '/blog.php', '/profile.php', '/contact.php', '/avatar.php',
        '/post_image.php', '/chat.php', '/chat_api.php',
    ];
    if (in_array($path, $allowedPhp, true)) {
        require $entry;
        return true;
    }
}

http_response_code(404);
exit('Not Found');
