<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
$user = require_login();
$errors = [];
$ok = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $bio = trim((string)($_POST['bio'] ?? ''));
    if (mb_strlen($bio) > 500) $errors[] = 'La descripción no puede superar 500 caracteres.';

    $avatarPath = $user['avatar_path'] ?? null;
    if (!empty($_FILES['avatar']['name'])) {
        $f = $_FILES['avatar'];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors[] = 'No se pudo subir la imagen.';
        } else {
            if (($f['size'] ?? 0) > 2 * 1024 * 1024) $errors[] = 'La imagen debe pesar máximo 2MB.';
            $tmp = (string)$f['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp) ?: '';
            $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($map[$mime])) $errors[] = 'Formato no permitido. Usa JPG, PNG o WEBP.';
            if (!$errors) {
                $name = bin2hex(random_bytes(16)) . '.' . $map[$mime];
                $destDir = __DIR__ . '/storage/uploads/avatars';
                if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                $dest = $destDir . '/' . $name;
                if (!move_uploaded_file($tmp, $dest)) {
                    $errors[] = 'No se pudo guardar la imagen.';
                } else {
                    $old = $user['avatar_path'] ? $destDir . '/' . basename((string)$user['avatar_path']) : null;
                    if ($old && is_file($old)) @unlink($old);
                    $avatarPath = $name;
                }
            }
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET bio = ?, avatar_path = ? WHERE id = ?');
        $stmt->execute([$bio !== '' ? $bio : null, $avatarPath, (int)$user['id']]);
        $user = require_login();
        $ok = 'Perfil actualizado.';
    }
}

$avatar = $user['avatar_path'] ? 'avatar.php?id=' . (int)$user['id'] : 'media/img/icon.webp';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Perfil | GAME-SA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css"><script src="scripts/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="dashboard.php" aria-label="GAME-SA inicio"><span class="brand__mark" aria-hidden="true">◆</span><span class="brand__name">GAME-SA</span><span class="brand__home" aria-hidden="true">Inicio</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú"><span class="menu-toggle__icon" aria-hidden="true">☰</span><span class="menu-toggle__text">Menú</span></button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <a href="blog.php">Blog</a><a href="profile.php" aria-current="page">Perfil</a><a href="contact.php">Contacto</a>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>
<main id="contenido" tabindex="-1" class="page-shell">
  <section class="panel panel--narrow">
    <p class="eyebrow">Perfil</p>
    <h1>Tu perfil</h1>
    <?php if ($ok): ?><div class="notice" role="status" tabindex="-1" data-autofocus><?= e($ok) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="notice notice--error" role="alert" tabindex="-1" data-autofocus><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="profile.php" enctype="multipart/form-data" class="auth-form">
      <?= csrf_field() ?>
      <div class="profile-avatar-row">
        <img class="avatar" src="<?= e($avatar) ?>" alt="Avatar actual" width="72" height="72">
        <div class="field field--grow">
          <label class="field__label" for="avatar">Foto de perfil (JPG, PNG, WEBP, máx. 2MB)</label>
          <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
        </div>
      </div>
      <div class="field">
        <label class="field__label" for="bio">Descripción</label>
        <textarea id="bio" name="bio" maxlength="500" placeholder="Cuéntale algo al resto..."><?= e((string)($user['bio'] ?? '')) ?></textarea>
      </div>
      <button class="btn btn--primary btn--lg auth-submit" type="submit">Guardar perfil</button>
    </form>
  </section>
</main>
</body>
</html>
