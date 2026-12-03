<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/dashboard.php';

$user = require_login();
$displayName = (string) $user['username'];
$bio = trim((string) ($user['bio'] ?? ''));
$avatar = $user['avatar_path'] ? 'avatar.php?id=' . (int) $user['id'] : 'media/img/icon.webp';

$justLoggedIn = !empty($_SESSION['just_logged_in']);
$firstVisit = !empty($_SESSION['just_registered']) || $user['last_login_at'] === null;
$previousLoginAt = $_SESSION['previous_login_at'] ?? null;
unset($_SESSION['just_logged_in'], $_SESSION['just_registered']);

$hasAvatar = !empty($user['avatar_path']);
$hasBio = $bio !== '';
$steps = ($hasAvatar ? 1 : 0) + ($hasBio ? 1 : 0);

$summary = dashboard_summary(db(), (int) $user['id']);
$hasPlayed = $summary['last_game_at'] !== null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Mi inicio | GAME-SA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css"><script src="scripts/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="dashboard.php" aria-label="GAME-SA, ir a mi inicio"><span class="brand__mark" aria-hidden="true">◆</span><span class="brand__name">GAME-SA</span><span class="brand__home" aria-hidden="true">Inicio</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú"><span class="menu-toggle__icon" aria-hidden="true">☰</span><span class="menu-toggle__text">Menú</span></button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <a href="blog.php">Blog</a>
    <a href="profile.php">Perfil</a>
    <a href="contact.php">Contacto</a>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>

<main id="contenido" tabindex="-1" class="page-shell dash">
  <section class="panel dash-hero" aria-labelledby="dash-title">
    <div class="dash-hero__identity">
      <img class="avatar avatar--lg" src="<?= e($avatar) ?>" alt="Tu avatar" width="112" height="112">
      <div class="dash-hero__copy">
        <p class="eyebrow"><?= $firstVisit ? 'Tu primera visita' : 'Mi inicio' ?></p>
        <h1 id="dash-title"><?= $firstVisit ? '¡Hola, ' . e($displayName) . '!' : 'Bienvenido de nuevo, ' . e($displayName) ?></h1>
        <?php if ($justLoggedIn): ?><p class="dash-hero__flash" role="status">Sesión iniciada correctamente.</p><?php endif; ?>
        <p class="muted">
          <?php if ($firstVisit): ?>
            Tu cuenta ya está lista. Completa tu perfil y lanza tu primera partida.
          <?php else: ?>
            Último acceso: <?= dashboard_format_date(is_string($previousLoginAt) ? $previousLoginAt : null) ?> ·
            Miembro desde: <?= dashboard_format_date((string) ($user['created_at'] ?? '')) ?>
          <?php endif; ?>
        </p>
      </div>
    </div>
    <div class="dash-hero__cta">
      <a class="btn btn--primary btn--lg" href="play.php"><?= $hasPlayed ? 'Volver a jugar' : 'Jugar ahora' ?></a>
      <p class="play__note">Acceso anticipado gratuito a Scarf Rise.</p>
    </div>
  </section>

  <section class="dash-section" aria-labelledby="quick-title">
    <h2 class="dash-section__title" id="quick-title">Accesos rápidos</h2>
    <div class="quick-grid">
      <a class="quick-card" href="play.php"><span class="quick-card__icon" aria-hidden="true">▶</span><span class="quick-card__text"><strong>Jugar</strong><small>Entra en Scarf Rise</small></span></a>
      <a class="quick-card" href="blog.php"><span class="quick-card__icon" aria-hidden="true">✎</span><span class="quick-card__text"><strong>Blog</strong><small>Publica y conecta</small></span></a>
      <a class="quick-card" href="profile.php"><span class="quick-card__icon" aria-hidden="true">☺</span><span class="quick-card__text"><strong>Perfil</strong><small>Tu foto y biografía</small></span></a>
      <a class="quick-card" href="contact.php"><span class="quick-card__icon" aria-hidden="true">✉</span><span class="quick-card__text"><strong>Contacto</strong><small>Escríbenos</small></span></a>
    </div>
  </section>

  <div class="dash-columns">
    <section class="panel" aria-labelledby="profile-title">
      <p class="eyebrow">Tu perfil</p>
      <h2 id="profile-title">Completa tu identidad</h2>
      <div class="progress" data-progress="<?= $steps ?>" role="progressbar" aria-valuenow="<?= $steps ?>" aria-valuemin="0" aria-valuemax="2" aria-label="Perfil completado">
        <div class="progress__fill"></div>
      </div>
      <ul class="checklist">
        <li class="<?= $hasAvatar ? 'is-done' : '' ?>"><span aria-hidden="true"><?= $hasAvatar ? '✓' : '○' ?></span> Foto de perfil</li>
        <li class="<?= $hasBio ? 'is-done' : '' ?>"><span aria-hidden="true"><?= $hasBio ? '✓' : '○' ?></span> Descripción</li>
      </ul>
      <p class="muted"><?= $steps === 2 ? '¡Tu perfil está al día!' : 'Cuéntale algo al resto de jugadores.' ?></p>
      <p class="dash-actions"><a class="btn btn--ghost" href="profile.php"><?= $steps === 2 ? 'Editar perfil' : 'Configurar perfil' ?></a></p>
    </section>

    <section class="panel" aria-labelledby="activity-title">
      <p class="eyebrow">Actividad</p>
      <h2 id="activity-title">Tu recorrido</h2>
      <dl class="fact-list">
        <dt>Última partida</dt>
        <dd><?= dashboard_format_date($summary['last_game_at']) ?></dd>
        <dt>Último acceso</dt>
        <dd><?= dashboard_format_date(is_string($previousLoginAt) ? $previousLoginAt : null) ?></dd>
        <dt>Miembro desde</dt>
        <dd><?= dashboard_format_date((string) ($user['created_at'] ?? '')) ?></dd>
      </dl>
      <p class="muted">Las partidas no guardan progreso: cada inicio abre una sesión nueva del juego.</p>
    </section>
  </div>

  <section class="panel dash-social" id="comunidad" aria-labelledby="social-title">
    <p class="eyebrow">Comunidad</p>
    <h2 id="social-title">Lo que pasa a tu alrededor</h2>
    <div class="dash-stats">
      <a class="dash-stat" href="blog.php#solicitudes"><strong><?= $summary['pending_requests'] ?></strong><small>Solicitudes pendientes</small></a>
      <a class="dash-stat" href="blog.php#amigos"><strong><?= $summary['friends'] ?></strong><small>Amigos</small></a>
    </div>
    <h3>Últimas publicaciones</h3>
    <div class="stack">
      <?php foreach ($summary['posts'] as $post): ?>
        <?php $postAvatar = $post['avatar_path'] ? 'avatar.php?id=' . (int) $post['uid'] : 'media/img/icon.webp'; ?>
        <article class="post">
          <div class="post__meta"><img class="avatar avatar--sm" src="<?= e($postAvatar) ?>" alt="" width="44" height="44"><strong><?= e((string) $post['username']) ?></strong><span><?= dashboard_format_date((string) $post['created_at']) ?></span></div>
          <div class="post__body"><?= e((string) $post['body']) ?></div>
        </article>
      <?php endforeach; ?>
      <?php if (!$summary['posts']): ?>
        <p class="muted">Aún no hay publicaciones. Sé el primero en escribir en el blog.</p>
      <?php endif; ?>
    </div>
    <p class="dash-actions"><a class="btn btn--ghost" href="blog.php">Abrir blog</a></p>
  </section>
</main>
</body>
</html>
