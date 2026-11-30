<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

secure_session_start();

function deny_game_access(): never
{
    // Requisito: acceso inválido / otro usuario / sin sesión -> inicio.
    redirect('/index.php');
}

$user = current_user();
if (!$user) {
    deny_game_access();
}

$token = $_GET['token'] ?? '';
$file = $_GET['f'] ?? 'index.html';
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    deny_game_access();
}
if (!is_string($file) || $file === '') {
    deny_game_access();
}

$tokenHash = hash('sha256', $token);
$stmt = db()->prepare(
    'SELECT id, user_id, session_id, expires_at, revoked_at
     FROM game_access_tokens
     WHERE token_hash = ? LIMIT 1'
);
$stmt->execute([$tokenHash]);
$row = $stmt->fetch();
if (!$row) {
    deny_game_access();
}
if ((int) $row['user_id'] !== (int) $user['id']) {
    deny_game_access();
}
if (!hash_equals((string) $row['session_id'], (string) session_id())) {
    deny_game_access();
}
if (!empty($row['revoked_at'])) {
    deny_game_access();
}
$expiresAt = strtotime((string) $row['expires_at']);
if ($expiresAt === false || time() > $expiresAt) {
    deny_game_access();
}

// Mark token as used (audit only; token remains valid for the session until expiry/revoke).
if (empty($row['used_at'])) {
    try {
        db()->prepare('UPDATE game_access_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL')->execute([(int) $row['id']]);
    } catch (Throwable $e) {
        // Non-fatal
    }
}

$file = str_replace('\\', '/', $file);
if (str_starts_with($file, '/') || str_contains($file, '..') || str_contains($file, "\0")) {
    http_response_code(403);
    exit('Forbidden');
}

$allowedExt = ['html', 'js', 'wasm', 'pck', 'png', 'jpg', 'jpeg', 'webp', 'ico', 'svg', 'json', 'map', 'audio.worklet.js', 'audio.position.worklet.js'];
$baseName = basename($file);
$ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
// handle double extensions like .audio.worklet.js
if (str_ends_with(strtolower($baseName), '.audio.worklet.js')) {
    $ext = 'audio.worklet.js';
} elseif (str_ends_with(strtolower($baseName), '.audio.position.worklet.js')) {
    $ext = 'audio.position.worklet.js';
}
if (!in_array($ext, $allowedExt, true)) {
    http_response_code(403);
    exit('Forbidden');
}

$allowedDir = realpath(dirname(__DIR__) . '/storage/game/Scarf Rise v0.0.1');
if ($allowedDir === false) {
    http_response_code(500);
    exit('Game not found');
}
$target = realpath($allowedDir . DIRECTORY_SEPARATOR . $file);
if ($target === false || !str_starts_with($target, $allowedDir . DIRECTORY_SEPARATOR)) {
    http_response_code(403);
    exit('Forbidden');
}
if (!is_file($target)) {
    http_response_code(404);
    exit('Not found');
}

$mime = 'application/octet-stream';
switch ($ext) {
    case 'html': $mime = 'text/html; charset=UTF-8'; break;
    case 'js':
    case 'audio.worklet.js':
    case 'audio.position.worklet.js':
        $mime = 'text/javascript; charset=UTF-8'; break;
    case 'wasm': $mime = 'application/wasm'; break;
    case 'pck': $mime = 'application/octet-stream'; break;
    case 'png': $mime = 'image/png'; break;
    case 'jpg':
    case 'jpeg': $mime = 'image/jpeg'; break;
    case 'webp': $mime = 'image/webp'; break;
    case 'ico': $mime = 'image/x-icon'; break;
    case 'svg': $mime = 'image/svg+xml'; break;
    case 'json': $mime = 'application/json; charset=UTF-8'; break;
    case 'map': $mime = 'application/json; charset=UTF-8'; break;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
// Godot export can require isolation headers depending on features.
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Embedder-Policy: require-corp');
header('Cross-Origin-Resource-Policy: same-origin');

if ($ext === 'html') {
    $html = file_get_contents($target);
    if ($html === false) {
        http_response_code(500);
        exit('Error');
    }
    $tokenQs = 'token=' . rawurlencode($token);
    // Rewrite asset references to go through the gate.
    $replacements = [
        'href="corruption.icon.png"' => 'href="gate.php?f=corruption.icon.png&' . $tokenQs . '"',
        'href="corruption.apple-touch-icon.png"' => 'href="gate.php?f=corruption.apple-touch-icon.png&' . $tokenQs . '"',
        'src="corruption.png"' => 'src="gate.php?f=corruption.png&' . $tokenQs . '"',
        'src="corruption.js"' => 'src="gate.php?f=corruption.js&' . $tokenQs . '"',
        '"executable":"corruption"' => '"executable":"gate.php?f=corruption&' . $tokenQs . '"',
    ];
    $html = str_replace(array_keys($replacements), array_values($replacements), $html);
    // Also rewrite any remaining direct corruption.* references in JS/CSS context.
    $html = preg_replace_callback('/(["\'])(corruption\.(?:pck|wasm|js|png|icon\.png|apple-touch-icon\.png|audio\.worklet\.js|audio\.position\.worklet\.js))\1/', function ($m) use ($tokenQs) {
        return $m[1] . 'gate.php?f=' . rawurlencode($m[2]) . '&' . $tokenQs . $m[1];
    }, $html);
    // Make executable path work: Godot uses executable as base to load .wasm/.pck. 
    // Better approach: replace executable with "corruption" but intercept fetch via service worker is complex.
    // Simpler: set executable to a path that gate can understand by passing base name; 
    // we'll also handle "corruption" as f=corruption.wasm/pck requests via prefix match below? No.
    // Instead, patch the config executable back to "corruption" and patch Engine load paths.
    $html = str_replace('"executable":"gate.php?f=corruption&' . $tokenQs . '"', '"executable":"corruption"', $html);
    // Inject a small fetch/XHR rewrite shim before corruption.js loads, so .wasm/.pck requests go through gate.
    $shim = <<<'SHIM'
<script>
(function(){
  var token = TOKEN_PLACEHOLDER;
  var gate = "gate.php";
  function rewrite(url){
    try {
      var u = new URL(url, location.href);
      if (u.origin !== location.origin) return url;
      var p = u.pathname.split('/').pop();
      if (!p) return url;
      if (/^corruption(\.|$)/.test(p) || /\.(pck|wasm|js|png|worklet\.js)$/.test(p)) {
        if (u.pathname.indexOf('gate.php') !== -1) return url;
        u.pathname = location.pathname.replace(/[^\/]*$/, '') + gate;
        u.searchParams.set('f', p);
        u.searchParams.set('token', token);
        return u.toString();
      }
    } catch(e) {}
    return url;
  }
  var _fetch = window.fetch;
  window.fetch = function(input, init){
    if (typeof input === 'string') input = rewrite(input);
    else if (input && input.url) input = new Request(rewrite(input.url), input);
    return _fetch.call(this, input, init);
  };
  var _open = XMLHttpRequest.prototype.open;
  XMLHttpRequest.prototype.open = function(method, url){
    arguments[1] = rewrite(String(url));
    return _open.apply(this, arguments);
  };
  var _w = Worker;
  window.Worker = function(scriptURL, options){
    return new _w(rewrite(String(scriptURL)), options);
  };
})();
</script>
SHIM;
    $shim = str_replace('TOKEN_PLACEHOLDER', json_encode($token), $shim);
    $html = str_replace('<script src="gate.php?f=corruption.js&' . $tokenQs . '"></script>', $shim . "\n\t\t<script src=\"gate.php?f=corruption.js&" . $tokenQs . "\"></script>", $html);

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) strlen($html));
    echo $html;
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($target));
readfile($target);
