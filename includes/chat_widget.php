<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/social.php';

$widgetUser = current_user();
if ($widgetUser && db_table_exists(db(), 'private_messages')):
    $widgetUnread = unread_message_count(db(), (int) $widgetUser['id']);
    $unreadLabel = $widgetUnread > 99 ? '99+' : (string) $widgetUnread;
?>
<a class="chat-launcher" href="chat.php" data-chat-toggle aria-expanded="false" aria-controls="chat-window" aria-haspopup="dialog">
  <span class="chat-launcher__icon" aria-hidden="true">✉</span>
  <span class="chat-launcher__text">Mensajes</span>
  <span class="chat-launcher__badge" data-chat-badge<?= $widgetUnread > 0 ? '' : ' hidden' ?>><?= e($unreadLabel) ?></span>
</a>
<section class="chat-window" id="chat-window" data-chat-window role="dialog" aria-modal="false" aria-labelledby="chat-window-title" hidden>
  <header class="chat-window__head">
    <h2 class="chat-window__title" id="chat-window-title" data-chat-title>Mensajes privados</h2>
    <div class="chat-window__tools">
      <a class="chat-window__page-link" href="chat.php" data-chat-page-link>Abrir en pestaña</a>
      <button class="chat-window__close" type="button" data-chat-close aria-label="Cerrar mensajes">✕</button>
    </div>
  </header>

  <div class="chat-view" data-chat-view="list">
    <p class="chat-list-status" data-chat-list-status role="status">Cargando conversaciones…</p>
    <ul class="chat-friends" data-chat-list></ul>
  </div>

  <div class="chat-view chat-view--thread" data-chat-view="thread" hidden>
    <div class="chat-thread-head">
      <button class="chat-back" type="button" data-chat-back aria-label="Volver a conversaciones">←</button>
      <img class="avatar avatar--xs" src="media/img/icon.webp" alt="" width="30" height="30" data-chat-avatar>
      <strong data-chat-name>Conversación</strong>
    </div>
    <ol class="chat-messages" data-chat-messages aria-live="polite" aria-relevant="additions"></ol>
    <p class="chat-status" data-chat-status role="status"></p>
    <form class="chat-form" data-chat-form>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label class="sr-only" for="chat-message">Mensaje</label>
      <textarea id="chat-message" name="body" rows="2" maxlength="2000" placeholder="Escribe un mensaje…" required data-chat-input></textarea>
      <div class="chat-form__actions">
        <span class="chat-form__counter" data-chat-counter>0/2000</span>
        <button class="btn btn--primary btn--sm" type="submit" data-chat-send>Enviar</button>
      </div>
    </form>
  </div>
</section>
<script src="scripts/chat.js" defer></script>
<?php endif; ?>
