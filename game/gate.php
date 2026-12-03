<?php

declare(strict_types=1);

const GAME_DIR = 'Scarf Rise v0.0.3';
const GAME_EXECUTABLE = 'index';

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

$allowedDir = realpath(dirname(__DIR__) . '/storage/game/' . GAME_DIR);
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
    $exe = GAME_EXECUTABLE;
    // Rewrite asset references to go through the gate.
    $replacements = [
        'href="' . $exe . '.icon.png"' => 'href="gate.php?f=' . $exe . '.icon.png&' . $tokenQs . '"',
        'href="' . $exe . '.apple-touch-icon.png"' => 'href="gate.php?f=' . $exe . '.apple-touch-icon.png&' . $tokenQs . '"',
        'src="' . $exe . '.png"' => 'src="gate.php?f=' . $exe . '.png&' . $tokenQs . '"',
        'src="' . $exe . '.js"' => 'src="gate.php?f=' . $exe . '.js&' . $tokenQs . '"',
        '"executable":"' . $exe . '"' => '"executable":"gate.php?f=' . $exe . '&' . $tokenQs . '"',
    ];
    $html = str_replace(array_keys($replacements), array_values($replacements), $html);
    // Also rewrite any remaining executable asset references in href/src attributes.
    // Do not touch JSON keys (e.g. GODOT_CONFIG.fileSizes), only real asset URLs.
    $assetPattern = '/\b(href|src)=(["\'])' . preg_quote($exe, '/') . '\.(?:pck|wasm|js|png|icon\.png|apple-touch-icon\.png|audio\.worklet\.js|audio\.position\.worklet\.js)\2/i';
    $html = preg_replace_callback($assetPattern, function ($m) use ($tokenQs) {
        $file = substr($m[0], strlen($m[1]) + 2, -1);
        return $m[1] . '=' . $m[2] . 'gate.php?f=' . rawurlencode($file) . '&' . $tokenQs . $m[2];
    }, $html);
    // Godot uses "executable" as the base name to load .wasm/.pck. Keep it as the plain
    // basename and let the fetch/XHR shim below route those requests through the gate.
    $html = str_replace('"executable":"gate.php?f=' . $exe . '&' . $tokenQs . '"', '"executable":"' . $exe . '"', $html);
    // Inject a small fetch/XHR rewrite shim before the executable script loads, so .wasm/.pck requests go through gate.
    $shim = <<<'SHIM'
<script>
(function(){
  var token = TOKEN_PLACEHOLDER;
  var exe = EXE_PLACEHOLDER;
  var gate = "gate.php";
  function rewrite(url){
    try {
      var u = new URL(url, location.href);
      if (u.origin !== location.origin) return url;
      var p = u.pathname.split('/').pop();
      if (!p) return url;
      if (p === exe || p.indexOf(exe + '.') === 0 || /\.(pck|wasm|js|png|worklet\.js)$/.test(p)) {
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
    $shim = str_replace(
        ['TOKEN_PLACEHOLDER', 'EXE_PLACEHOLDER'],
        [json_encode($token), json_encode($exe)],
        $shim
    );
    $scriptTag = '<script src="gate.php?f=' . $exe . '.js&' . $tokenQs . '"></script>';
    $html = str_replace($scriptTag, $shim . "\n\t\t" . $scriptTag, $html);

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) strlen($html));
    echo $html;
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($target));
readfile($target);
