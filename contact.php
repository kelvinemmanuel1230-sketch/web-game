<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
secure_session_start();
$user = current_user();
$fieldErrors = [];
$errors = [];
$ok = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $body = trim((string) ($_POST['body'] ?? ''));
    $website = trim((string) ($_POST['website'] ?? ''));

    if ($website !== '') {
        $fieldErrors['form'] = 'No se pudo enviar el mensaje. Inténtalo de nuevo.';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $fieldErrors['name'] = 'Escribe tu nombre (máximo 100 caracteres).';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Escribe un correo válido o déjalo vacío.';
    }
    if ($subject === '' || mb_strlen($subject) > 150) {
        $fieldErrors['subject'] = 'Escribe un asunto (máximo 150 caracteres).';
    }
    if ($body === '' || mb_strlen($body) > 2000) {
        $fieldErrors['body'] = 'Escribe un mensaje (máximo 2000 caracteres).';
    }

    $errors = array_values($fieldErrors);
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, body) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email !== '' ? $email : null, $subject, $body]);
        $ok = 'Mensaje enviado. Gracias por escribirnos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Contacta con GAME-SA: reporta un bug del prototipo Scarf Rise, comparte una idea o propón una colaboración.">
  <title>Contacto | Scarf Rise</title>
  <link rel="icon" type="image/svg+xml" href="media/svg/logo.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css">
  <script src="scripts/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="<?= $user ? 'dashboard.php' : 'index.php' ?>" aria-label="<?= $user ? 'Ir a mi inicio' : 'Proyecto GAME-SA, ir al inicio' ?>">
    <span class="brand__mark" aria-hidden="true">◆</span>
    <span class="brand__name">GAME-SA</span>
    <span class="brand__home" aria-hidden="true">Inicio</span>
  </a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú">
    <span class="menu-toggle__icon" aria-hidden="true">☰</span>
    <span class="menu-toggle__text">Menú</span>
  </button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <?php if ($user): ?>
      <a href="blog.php">Blog</a>
      <a href="profile.php">Perfil</a>
      <a href="contact.php" aria-current="page">Contacto</a>
    <?php else: ?>
      <a href="index.php#el-juego">El prototipo</a>
      <a href="index.php#quienes-somos">Equipo</a>
      <a href="contact.php" aria-current="page">Contacto</a>
    <?php endif; ?>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>

<main id="contenido" tabindex="-1" class="page-shell contact-page">
  <section class="contact-hero" aria-labelledby="contacto-title">
    <div class="contact-hero__brand">
      <img class="contact-hero__logo" src="media/svg/logo.svg" alt="" width="128" height="128" decoding="async">
      <div>
        <p class="eyebrow">Contacto</p>
        <h1 id="contacto-title">Hablemos de Scarf Rise</h1>
        <p>¿Encontraste un bug, tienes una idea o quieres colaborar? Escríbenos: leemos todo.</p>
      </div>
    </div>
    <ul class="contact-links" aria-label="Motivos para escribir">
      <li><span>Reportes</span><strong>Bugs y errores del prototipo</strong></li>
      <li><span>Ideas</span><strong>Mejoras y sugerencias</strong></li>
      <li><span>Colaboración</span><strong>Arte, música o código</strong></li>
    </ul>
  </section>

  <div class="contact-grid">
    <section class="panel contact-panel" aria-labelledby="form-title">
      <p class="eyebrow">Formulario</p>
      <h2 id="form-title">Escríbenos</h2>
      <p class="muted contact-intro">
        Los campos con <span class="field__req" aria-hidden="true">*</span> son obligatorios.
        Si es un bug, cuéntanos qué esperabas que ocurriera.
      </p>

      <?php if ($ok): ?>
        <div class="notice notice--success" role="status" tabindex="-1" data-autofocus>
          <strong><?= e($ok) ?></strong>
          <p>Te responderemos en cuanto podamos. Mientras tanto, puedes <a href="index.php">volver al inicio</a>.</p>
        </div>
        <p><a class="btn btn--ghost btn--sm" href="contact.php">Enviar otro mensaje</a></p>
      <?php else: ?>
        <?php if ($errors): ?>
          <div class="notice notice--error" id="form-errors" role="alert" aria-live="assertive" tabindex="-1" data-autofocus>
            <p><strong>Revisa el formulario:</strong></p>
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="contact.php" class="auth-form contact-form" novalidate>
          <?= csrf_field() ?>

          <div class="field field--hp" aria-hidden="true">
            <label for="website">No rellenar</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="field<?= isset($fieldErrors['name']) ? ' field--error' : '' ?>">
            <label class="field__label" for="contact-name">Nombre <span class="field__req" aria-hidden="true">*</span></label>
            <input type="text" id="contact-name" name="name" maxlength="100" required autocomplete="name" value="<?= e((string) ($_POST['name'] ?? '')) ?>" <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="error-name"' : '' ?>>
            <?php if (isset($fieldErrors['name'])): ?>
              <small class="field__error" id="error-name"><?= e($fieldErrors['name']) ?></small>
            <?php endif; ?>
          </div>

          <div class="field<?= isset($fieldErrors['email']) ? ' field--error' : '' ?>">
            <label class="field__label" for="contact-email">Correo</label>
            <input type="email" id="contact-email" name="email" maxlength="255" autocomplete="email" placeholder="example@email.com" value="<?= e((string) ($_POST['email'] ?? '')) ?>" <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="error-email"' : '' ?>>
            <?php if (isset($fieldErrors['email'])): ?>
              <small class="field__error" id="error-email"><?= e($fieldErrors['email']) ?></small>
            <?php endif; ?>
          </div>

          <div class="field<?= isset($fieldErrors['subject']) ? ' field--error' : '' ?>">
            <label class="field__label" for="contact-subject">Asunto <span class="field__req" aria-hidden="true">*</span></label>
            <input type="text" id="contact-subject" name="subject" maxlength="150" required placeholder="Bug, idea, colaboración…" value="<?= e((string) ($_POST['subject'] ?? '')) ?>" <?= isset($fieldErrors['subject']) ? 'aria-invalid="true" aria-describedby="error-subject"' : '' ?>>
            <?php if (isset($fieldErrors['subject'])): ?>
              <small class="field__error" id="error-subject"><?= e($fieldErrors['subject']) ?></small>
            <?php endif; ?>
          </div>

          <div class="field<?= isset($fieldErrors['body']) ? ' field--error' : '' ?>">
            <label class="field__label" for="contact-body">Mensaje <span class="field__req" aria-hidden="true">*</span></label>
            <textarea id="contact-body" name="body" maxlength="2000" rows="8" required placeholder="Cuéntanos qué pasó, en qué navegador y qué esperabas que ocurriera…" <?= isset($fieldErrors['body']) ? 'aria-invalid="true" aria-describedby="error-body"' : '' ?>><?= e((string) ($_POST['body'] ?? '')) ?></textarea>
            <?php if (isset($fieldErrors['body'])): ?>
              <small class="field__error" id="error-body"><?= e($fieldErrors['body']) ?></small>
            <?php endif; ?>
          </div>
          <button class="btn btn--primary btn--lg auth-submit" type="submit">Enviar mensaje</button>
        </form>
      <?php endif; ?>
    </section>

    <aside class="panel contact-aside">
      <p class="eyebrow">Antes de escribir</p>
      <h2>Ayúdanos a reproducirlo</h2>
      <p>
        Si envías un bug, incluye qué pasó, en qué navegador y qué esperabas que ocurriera.
        Con eso podemos revisarlo mucho más rápido.
      </p>
      <ul class="contact-list">
        <li>Prototipo v0.0.1</li>
        <li>Se juega con teclado</li>
        <li>Acceso anticipado gratuito</li>
      </ul>
      <a class="btn btn--ghost btn--sm" href="index.php">Volver al inicio</a>
    </aside>
  </div>
</main>

<footer class="footer">
  <div class="footer__inner">
    <div class="footer__brand-block">
      <p class="footer__brand">GAME-SA</p>
      <p class="footer__tagline">Creamos videojuegos y páginas web con estilo propio, un píxel a la vez.</p>
    </div>
    <nav class="footer__nav" aria-label="Navegación del pie de página">
      <a href="index.php">Inicio</a>
      <a href="index.php#el-juego">El prototipo</a>
      <a href="index.php#quienes-somos">Equipo</a>
      <a href="contact.php">Contacto</a>
    </nav>
  </div>
  <p class="footer__legal">© <span id="year">2026</span> Proyecto GAME-SA. Hecho con mucho café y píxeles.</p>
</footer>
</body>
</html>
