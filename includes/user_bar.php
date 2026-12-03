<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/social.php';
$u = current_user();
$unreadMessages = $u ? unread_message_count(db(), (int) $u['id']) : 0;
$unreadMessagesLabel = $unreadMessages > 99 ? '99+' : (string) $unreadMessages;
$authNext = isset($authNext) && is_string($authNext) ? sanitize_next($authNext) : '/play.php';
$loginHref = 'login.php?next=' . urlencode($authNext);
$registerHref = 'login.php?mode=register&next=' . urlencode($authNext);
?>
<div class="top-bar__actions">
  <?php if ($u): ?>
    <?php $userAvatar = $u['avatar_path'] ? 'avatar.php?id=' . (int) $u['id'] : 'media/img/icon.webp'; ?>
    <div class="user-menu" data-user-menu>
      <button class="user-menu__trigger" id="user-menu-trigger" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="user-menu-panel">
        <img class="avatar avatar--xs" src="<?= e($userAvatar) ?>" alt="" width="30" height="30">
        <span class="user-menu__name"><?= e((string) $u['username']) ?></span>
        <span class="user-menu__chevron" aria-hidden="true">▾</span>
      </button>
      <div class="user-menu__panel" id="user-menu-panel" hidden>
        <p class="user-menu__hello">Sesión iniciada como <strong><?= e((string) $u['username']) ?></strong></p>
        <a href="dashboard.php">Mi inicio</a>
        <a href="play.php">Jugar</a>
        <a href="blog.php">Blog</a>
        <a href="chat.php">Mensajes <span class="user-menu__badge" data-chat-menu-badge<?= $unreadMessages > 0 ? '' : ' hidden' ?>><?= e($unreadMessagesLabel) ?></span></a>
        <a href="profile.php">Perfil</a>
        <form action="logout.php" method="post" class="user-menu__logout"><?= csrf_field() ?><button type="submit">Cerrar sesión</button></form>
      </div>
    </div>
  <?php elseif (empty($hideAuthCta)): ?>
    <a class="btn btn--primary btn--sm" href="<?= e($registerHref) ?>">Crear cuenta</a>
    <a class="top-bar__login" href="<?= e($loginHref) ?>">Entrar</a>
  <?php endif; ?>
  <button class="a11y-toggle" type="button" aria-expanded="false" aria-pressed="false" aria-controls="a11y-panel" title="Opciones de accesibilidad" aria-label="Opciones de accesibilidad">
    <span class="a11y-toggle__icon" aria-hidden="true">♿</span>
    <span class="a11y-toggle__text">Accesibilidad</span>
  </button>
  <?php require __DIR__ . '/a11y_panel.php'; ?>
</div>
