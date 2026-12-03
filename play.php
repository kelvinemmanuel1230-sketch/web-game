<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

secure_session_start();
$user = current_user();
if (!$user) {
    redirect('/login.php?next=' . urlencode('/play.php'));
}

// Revoke previous active tokens for this session to keep "the session that loaded the game" semantics tight.
$pdo = db();
$pdo->prepare('UPDATE game_access_tokens SET revoked_at = NOW() WHERE user_id = ? AND session_id = ? AND revoked_at IS NULL')
    ->execute([(int) $user['id'], session_id()]);

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$expiresAt = (new DateTimeImmutable('+15 minutes'))->format('Y-m-d H:i:s');
$ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : null;
$ua = isset($_SERVER['HTTP_USER_AGENT']) && is_string($_SERVER['HTTP_USER_AGENT']) ? hash('sha256', $_SERVER['HTTP_USER_AGENT']) : null;

$stmt = $pdo->prepare('INSERT INTO game_access_tokens (user_id, session_id, token_hash, expires_at, ip, user_agent_hash) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([(int) $user['id'], session_id(), $tokenHash, $expiresAt, $ip, $ua]);

$gameSrc = 'game/gate.php?f=index.html&token=' . urlencode($token);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="referrer" content="no-referrer">
    <title>Jugar | GAME-SA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="styles/style.css">
    <script src="scripts/main.js" defer></script>
</head>
<body class="game-page">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="top-bar">
        <a class="brand" href="index.php" aria-label="Proyecto GAME-SA, ir al inicio">
            <span class="brand__mark" aria-hidden="true">◆</span>
            <span class="brand__name">GAME-SA</span>
            <span class="brand__home" aria-hidden="true">Inicio</span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú">
            <span class="menu-toggle__icon" aria-hidden="true">☰</span>
            <span class="menu-toggle__text">Menú</span>
        </button>
        <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
            <a href="index.php#quienes-somos">Quiénes somos</a>
            <a href="contact.php">Contacto</a>
            <a href="play.php" aria-current="page">Jugar</a>
        </nav>
        <?php require __DIR__ . '/includes/user_bar.php'; ?>
    </header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>

    <main id="contenido" tabindex="-1" class="section game-shell-wrap">
        <div class="section__head game-head">
            <p class="eyebrow">Acceso anticipado</p>
            <h1>Scarf Rise</h1>
            <p class="section__lead">Sesión activa. Si compartes este enlace, no funcionará en otra cuenta o sesión.</p>
        </div>
        <div class="game-frame-panel">
            <iframe class="game-frame" src="<?= e($gameSrc) ?>" title="Scarf Rise" allow="autoplay; fullscreen; gamepad" referrerpolicy="no-referrer"></iframe>
        </div>
    </main>
</body>
</html>
