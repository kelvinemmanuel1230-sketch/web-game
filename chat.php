<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/chat.php';

$user = require_login();
$uid = (int) $user['id'];
$db = db();
$chatAvailable = db_table_exists($db, 'private_messages');
$errors = [];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $friendId = isset($_POST['friend']) && ctype_digit((string) $_POST['friend']) ? (int) $_POST['friend'] : 0;

    if ($action === 'send') {
        $body = trim((string) ($_POST['body'] ?? ''));
        if (!$chatAvailable) {
            $errors[] = 'La mensajería todavía no está disponible.';
        } elseif ($friendId <= 0 || !chat_peer($db, $friendId) || !are_friends($db, $uid, $friendId)) {
            $errors[] = 'Solo puedes escribir a tus amigos.';
        } elseif ($body === '' || mb_strlen($body) > 2000) {
            $errors[] = 'El mensaje debe tener entre 1 y 2000 caracteres.';
        } elseif (chat_is_rate_limited($db, $uid)) {
            $errors[] = 'Estás enviando mensajes demasiado rápido. Espera un momento.';
        } else {
            chat_insert_message($db, $uid, $friendId, $body);
            redirect('chat.php?friend=' . $friendId . '&enviado=1#mensajes');
        }
    }
}

$friendId = isset($_GET['friend']) && ctype_digit((string) $_GET['friend']) ? (int) $_GET['friend'] : 0;
$friend = $friendId > 0 ? chat_peer($db, $friendId) : null;
if (!$friend || !are_friends($db, $uid, $friendId)) {
    $friendId = 0;
    $friend = null;
}

$conversations = chat_conversation_summaries($db, $uid);
$messages = [];
if ($friendId > 0) {
    chat_mark_read($db, $uid, $friendId);
    $messages = chat_thread($db, $uid, $friendId, 0, 100);
}

$sent = (string) ($_GET['enviado'] ?? '') === '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Mensajes privados de GAME-SA entre amigos.">
  <title>Mensajes | GAME-SA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css">
  <script src="scripts/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="dashboard.php" aria-label="GAME-SA, ir a mi inicio"><span class="brand__mark" aria-hidden="true">◆</span><span class="brand__name">GAME-SA</span><span class="brand__home" aria-hidden="true">Inicio</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú"><span class="menu-toggle__icon" aria-hidden="true">☰</span><span class="menu-toggle__text">Menú</span></button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <a href="blog.php">Blog</a><a href="profile.php">Perfil</a><a href="contact.php">Contacto</a><a href="chat.php" aria-current="page">Mensajes</a>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<main id="contenido" tabindex="-1" class="page-shell chat-page">
  <?php if ($sent): ?><div class="notice" role="status" tabindex="-1" data-autofocus>Mensaje enviado.</div><?php endif; ?>
  <?php if (!$chatAvailable): ?><div class="notice" role="status">La mensajería todavía no está disponible. Se activará al aplicar la migración de la base de datos.</div><?php endif; ?>
  <?php if ($errors): ?><div class="notice notice--error" role="alert" tabindex="-1" data-autofocus><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <section class="panel chat-page__shell" aria-labelledby="chat-page-title">
    <div class="chat-page__head">
      <p class="eyebrow">Mensajes</p>
      <h1 id="chat-page-title">Chat privado</h1>
      <p class="muted">Solo puedes conversar con usuarios que sean tus amigos.</p>
    </div>
    <div class="chat-page__layout">
      <aside class="chat-page__friends" aria-label="Conversaciones">
        <h2>Conversaciones</h2>
        <?php foreach ($conversations as $c): ?>
          <a class="chat-page__friend<?= $friendId === (int) $c['id'] ? ' is-active' : '' ?>" href="chat.php?friend=<?= (int) $c['id'] ?>"<?= $friendId === (int) $c['id'] ? ' aria-current="page"' : '' ?>>
            <img class="avatar avatar--sm" src="<?= e(chat_avatar_url($c)) ?>" alt="" width="44" height="44">
            <span class="chat-page__friend-copy">
              <strong><?= e((string) $c['username']) ?></strong>
              <span class="muted"><?= e($c['last_body'] !== null ? mb_substr((string) $c['last_body'], 0, 48) : 'Sin mensajes todavía') ?></span>
            </span>
            <?php if ((int) $c['unread'] > 0): ?><span class="unread-badge"><?= (int) $c['unread'] > 99 ? '99+' : (int) $c['unread'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
        <?php if (!$conversations): ?><p class="muted">Todavía no tienes amigos. Agrégalos desde el blog.</p><?php endif; ?>
      </aside>

      <section class="chat-page__thread" id="mensajes" aria-label="Conversación">
        <?php if ($friend): ?>
          <div class="chat-thread-head chat-thread-head--page">
            <img class="avatar avatar--sm" src="<?= e(chat_avatar_url($friend)) ?>" alt="" width="44" height="44">
            <strong><?= e((string) $friend['username']) ?></strong>
          </div>
          <ol class="chat-messages chat-messages--page">
            <?php foreach ($messages as $message): $mine = (int) $message['sender_id'] === $uid; $ts = strtotime((string) $message['created_at']) ?: time(); ?>
              <li class="chat-message<?= $mine ? ' chat-message--mine' : '' ?>">
                <div class="chat-message__body"><?= e((string) $message['body']) ?></div>
                <time class="chat-message__time" datetime="<?= e(date('c', $ts)) ?>"><?= e(date('d/m/Y H:i', $ts)) ?></time>
              </li>
            <?php endforeach; ?>
            <?php if (!$messages): ?><li class="muted">Todavía no hay mensajes. Escribe el primero.</li><?php endif; ?>
          </ol>
          <form method="post" action="chat.php" class="chat-form chat-form--page"<?= $chatAvailable ? '' : ' hidden' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send">
            <input type="hidden" name="friend" value="<?= (int) $friendId ?>">
            <label class="field__label" for="chat-page-message">Mensaje</label>
            <textarea id="chat-page-message" name="body" rows="3" maxlength="2000" required placeholder="Escribe un mensaje…"></textarea>
            <button class="btn btn--primary" type="submit">Enviar mensaje</button>
          </form>
        <?php else: ?>
          <p class="muted">Elige una conversación de la lista para empezar.</p>
        <?php endif; ?>
      </section>
    </div>
  </section>
</main>
</body>
</html>
