<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/social.php';
require_once __DIR__ . '/includes/blog.php';
require_once __DIR__ . '/includes/media.php';
require_once __DIR__ . '/includes/chat.php';

$user = current_user();
$uid = $user ? (int) $user['id'] : 0;
$errors = [];
$ok = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        redirect('login.php?next=' . urlencode('blog.php'));
    }

    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $pdo = db();

    if ($action === 'post') {
        $body = trim((string) ($_POST['body'] ?? ''));
        if (mb_strlen($body) > 1000) {
            $errors[] = 'La publicación no puede superar los 1000 caracteres.';
        }

        $files = $_FILES['images'] ?? null;
        $uploads = [];
        $fileCount = 0;
        if (is_array($files) && isset($files['name']) && is_array($files['name'])) {
            $fileCount = count($files['name']);
        }

        if ($fileCount > POST_IMAGE_MAX_COUNT) {
            $errors[] = 'Puedes adjuntar como máximo ' . POST_IMAGE_MAX_COUNT . ' imágenes.';
        }

        if ($fileCount > 0 && !db_table_exists($pdo, 'post_images')) {
            $errors[] = 'Las imágenes todavía no están disponibles. Inténtalo más tarde.';
            $fileCount = 0;
        }

        if ($fileCount > 0) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $alts = $_POST['alt'] ?? [];
            $alts = is_array($alts) ? $alts : [];

            for ($i = 0; $i < $fileCount; $i++) {
                $errorCode = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                if ($errorCode === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
                    $errors[] = 'Cada imagen debe pesar como máximo 2 MB.';
                    continue;
                }
                if ($errorCode !== UPLOAD_ERR_OK) {
                    $errors[] = 'No se pudo subir una de las imágenes.';
                    continue;
                }

                $size = (int) ($files['size'][$i] ?? 0);
                if ($size <= 0 || $size > POST_IMAGE_MAX_BYTES) {
                    $errors[] = 'Cada imagen debe pesar como máximo 2 MB.';
                    continue;
                }

                $tmp = (string) ($files['tmp_name'][$i] ?? '');
                if (!is_uploaded_file($tmp)) {
                    $errors[] = 'No se pudo procesar una de las imágenes.';
                    continue;
                }

                $mime = $finfo->file($tmp) ?: '';
                if (!post_image_is_allowed_mime($mime)) {
                    $errors[] = 'Formato no permitido. Usa JPG, PNG, WebP o GIF.';
                    continue;
                }

                $info = @getimagesize($tmp);
                if (!is_array($info) || $info[0] <= 0 || $info[1] <= 0) {
                    $errors[] = 'Una de las imágenes no es válida.';
                    continue;
                }
                if (($info[0] * $info[1]) > POST_IMAGE_MAX_PIXELS) {
                    $errors[] = 'Una de las imágenes tiene demasiados píxeles.';
                    continue;
                }

                $alt = trim((string) ($alts[$i] ?? ''));
                if (mb_strlen($alt) > 255) {
                    $alt = mb_substr($alt, 0, 255);
                }

                $uploads[] = [
                    'tmp' => $tmp,
                    'mime' => $mime,
                    'width' => (int) $info[0],
                    'height' => (int) $info[1],
                    'animated' => post_image_is_animated($tmp, $mime),
                    'alt' => $alt,
                ];
            }
        }

        if ($body === '' && $uploads === [] && !$errors) {
            $errors[] = 'Escribe algo o adjunta al menos una imagen.';
        }

        if (!$errors) {
            $moved = [];
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO posts (user_id, body) VALUES (?, ?)')->execute([$uid, $body]);
                $postId = (int) $pdo->lastInsertId();

                $dir = post_upload_dir();
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                    throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
                }

                $insertImage = $pdo->prepare(
                    'INSERT INTO post_images (post_id, file_name, mime, width, height, is_animated, alt_text, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );

                foreach ($uploads as $index => $upload) {
                    $extension = post_image_mime_map()[$upload['mime']];
                    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
                    $destination = $dir . '/' . $fileName;

                    if (!move_uploaded_file($upload['tmp'], $destination)) {
                        throw new RuntimeException('No se pudo guardar una imagen.');
                    }
                    $moved[] = $destination;

                    $insertImage->execute([
                        $postId,
                        $fileName,
                        $upload['mime'],
                        $upload['width'],
                        $upload['height'],
                        $upload['animated'] ? 1 : 0,
                        $upload['alt'] !== '' ? $upload['alt'] : null,
                        $index,
                    ]);
                }

                $pdo->commit();
                redirect('blog.php?ok=posted#feed');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($moved as $path) {
                    @unlink($path);
                }
                error_log('Blog upload: ' . $exception->getMessage());
                $errors[] = 'No se pudo crear la publicación. Inténtalo de nuevo.';
            }
        }
    } elseif ($action === 'delete_post') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        $owner = $pdo->prepare('SELECT id FROM posts WHERE id = ? AND user_id = ? LIMIT 1');
        $owner->execute([$postId, $uid]);

        if (!$owner->fetchColumn()) {
            $errors[] = 'No puedes eliminar esa publicación.';
        } else {
            $imageRows = [];
            if (db_table_exists($pdo, 'post_images')) {
                $images = $pdo->prepare('SELECT file_name FROM post_images WHERE post_id = ?');
                $images->execute([$postId]);
                $imageRows = $images->fetchAll();
            }

            $pdo->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?')->execute([$postId, $uid]);
            post_media_delete_files($imageRows);
            redirect('blog.php?ok=deleted#feed');
        }
    } elseif ($action === 'add_friend') {
        $target = trim((string) ($_POST['username'] ?? ''));
        $stmt = $pdo->prepare('SELECT id, username FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$target]);
        $other = $stmt->fetch();
        if (!$other || (int) $other['id'] === $uid) {
            $errors[] = 'No se pudo enviar la solicitud.';
        } else {
            $oid = (int) $other['id'];
            $stmt = $pdo->prepare('SELECT id, requester_id, addressee_id, status FROM friend_requests WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?) LIMIT 1');
            $stmt->execute([$uid, $oid, $oid, $uid]);
            $fr = $stmt->fetch();
            if (!$fr) {
                $pdo->prepare('INSERT INTO friend_requests (requester_id, addressee_id, status) VALUES (?, ?, "pending")')->execute([$uid, $oid]);
                $ok = 'Solicitud enviada.';
            } elseif ($fr['status'] === 'pending' && (int) $fr['addressee_id'] === $uid) {
                $pdo->prepare('UPDATE friend_requests SET status="accepted" WHERE id=?')->execute([(int) $fr['id']]);
                $ok = 'Solicitud aceptada.';
            } elseif ($fr['status'] === 'accepted') {
                $ok = 'Ya sois amigos.';
            } else {
                $errors[] = 'Ya existe una solicitud pendiente.';
            }
        }
    } elseif ($action === 'accept' || $action === 'decline') {
        $rid = (int) ($_POST['request_id'] ?? 0);
        $status = $action === 'accept' ? 'accepted' : 'declined';
        $pdo->prepare('UPDATE friend_requests SET status=? WHERE id=? AND addressee_id=? AND status="pending"')->execute([$status, $rid, $uid]);
        $ok = $action === 'accept' ? 'Solicitud aceptada.' : 'Solicitud rechazada.';
    }
}

$pdo = db();
$okMessages = [
    'posted' => 'Publicación creada.',
    'deleted' => 'Publicación eliminada.',
];
$okParam = (string) ($_GET['ok'] ?? '');
if ($ok === null && isset($okMessages[$okParam])) {
    $ok = $okMessages[$okParam];
}

$before = isset($_GET['before']) && ctype_digit((string) $_GET['before']) ? (int) $_GET['before'] : 0;
$feed = blog_feed($pdo, $before, 20);
$posts = $feed['posts'];

$pendingReqs = [];
$friendRows = [];
if ($user) {
    $pending = $pdo->prepare("SELECT fr.id, u.username, u.id AS uid, u.avatar_path FROM friend_requests fr JOIN users u ON u.id=fr.requester_id WHERE fr.addressee_id=? AND fr.status='pending' ORDER BY fr.created_at DESC");
    $pending->execute([$uid]);
    $pendingReqs = $pending->fetchAll();

    $friendRows = chat_friends($pdo, $uid);
}

$hasImages = false;
foreach ($posts as $post) {
    if ($post['images'] !== []) {
        $hasImages = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Blog público de GAME-SA: publicaciones, imágenes y novedades de la comunidad.">
  <title>Blog | GAME-SA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css">
  <script src="scripts/main.js" defer></script>
  <script src="scripts/blog.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="<?= $user ? 'dashboard.php' : 'index.php' ?>"><span class="brand__mark" aria-hidden="true">◆</span><span class="brand__name">GAME-SA</span><span class="brand__home" aria-hidden="true">Inicio</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú"><span class="menu-toggle__icon" aria-hidden="true">☰</span><span class="menu-toggle__text">Menú</span></button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <a href="blog.php" aria-current="page">Blog</a>
    <?php if ($user): ?><a href="profile.php">Perfil</a><?php endif; ?>
    <a href="contact.php">Contacto</a>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>
<main id="contenido" tabindex="-1" class="page-shell">
  <?php if ($ok): ?><div class="notice" role="status" tabindex="-1" data-autofocus><?= e($ok) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="notice notice--error" role="alert" tabindex="-1" data-autofocus><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="grid-2">
    <section class="stack" id="feed">
      <?php if ($user): ?>
        <div class="panel">
          <p class="eyebrow">Blog</p><h1>Comunidad</h1>
          <form method="post" action="blog.php" enctype="multipart/form-data" class="auth-form post-form" data-post-form>
            <?= csrf_field() ?><input type="hidden" name="action" value="post">
            <div class="field">
              <label class="field__label" for="post-body">¿Qué estás creando?</label>
              <textarea id="post-body" name="body" maxlength="1000" placeholder="Escribe algo para la comunidad..." data-post-body></textarea>
              <p class="field__hint"><span data-post-counter>0</span>/1000 caracteres</p>
            </div>
            <?php if (db_table_exists(db(), 'post_images')): ?>
            <div class="field">
              <label class="field__label" for="post-images">Imágenes (opcional, máximo 3 · 2 MB cada una)</label>
              <input type="file" id="post-images" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-post-images>
              <p class="field__hint">JPG, PNG, WebP o GIF. También se aceptan imágenes animadas.</p>
            </div>
            <div class="post-form__alt-fields" data-post-alt-fields></div>
            <div class="post-form__previews" data-post-previews aria-live="polite"></div>
            <?php endif; ?>
            <button class="btn btn--primary" type="submit">Publicar</button>
          </form>
        </div>
      <?php else: ?>
        <div class="panel stack">
          <p class="eyebrow">Blog público</p><h1>Comunidad</h1>
          <p class="muted">Cualquiera puede leer las publicaciones. Creá una cuenta para publicar, agregar amigos y chatear.</p>
          <div class="inline-actions">
            <a class="btn btn--primary" href="login.php?mode=register&amp;next=blog.php">Crear cuenta</a>
            <a class="btn btn--ghost" href="login.php?next=blog.php">Iniciar sesión</a>
          </div>
        </div>
      <?php endif; ?>

      <div class="panel stack">
        <h2>Publicaciones</h2>
        <?php foreach ($posts as $p):
            $username = (string) $p['username'];
            $av = $p['avatar_path'] ? 'avatar.php?id=' . (int) $p['uid'] : 'media/img/icon.webp';
            $time = blog_relative_time((string) $p['created_at']);
            $isOwner = $user && (int) $p['uid'] === $uid;
            $images = $p['images'];
        ?>
          <article class="post" id="post-<?= (int) $p['id'] ?>">
            <div class="post__meta">
              <img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44">
              <strong><?= e($username) ?></strong>
              <time datetime="<?= e($time['iso']) ?>" title="<?= e($time['full']) ?>"><?= e($time['label']) ?></time>
              <?php if ($isOwner): ?>
                <details class="post__menu">
                  <summary class="post__menu-toggle">Opciones</summary>
                  <form method="post" action="blog.php#feed" class="post__delete-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_post">
                    <input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                    <button class="post__delete-btn" type="submit">Eliminar publicación</button>
                  </form>
                </details>
              <?php endif; ?>
            </div>
            <?php if ((string) $p['body'] !== ''): ?><div class="post__body"><?= e((string) $p['body']) ?></div><?php endif; ?>
            <?php if ($images !== []): ?>
              <div class="post__media post__media--<?= count($images) ?>">
                <?php foreach ($images as $image):
                    $src = 'post_image.php?id=' . (int) $image['id'];
                    $alt = post_image_alt($image, $username);
                    $width = (int) $image['width'];
                    $height = (int) $image['height'];
                    $dimensions = ($width > 0 && $height > 0) ? ' width="' . $width . '" height="' . $height . '"' : '';
                ?>
                  <figure class="post-media<?= (int) $image['is_animated'] === 1 ? ' is-animated' : '' ?>" data-post-media>
                    <a class="post-media__link" href="<?= e($src) ?>" data-lightbox data-lightbox-src="<?= e($src) ?>" data-lightbox-alt="<?= e($alt) ?>">
                      <img src="<?= e($src) ?>" alt="<?= e($alt) ?>"<?= $dimensions ?> loading="lazy" decoding="async"<?= (int) $image['is_animated'] === 1 ? ' data-animated="1"' : '' ?>>
                    </a>
                    <?php if ((int) $image['is_animated'] === 1): ?>
                      <button class="post-media__toggle" type="button" data-media-pause aria-pressed="false">Pausar animación</button>
                    <?php endif; ?>
                  </figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
        <?php if (!$posts): ?><p class="muted">Aún no hay publicaciones.<?= $user ? ' Sé el primero.' : '' ?></p><?php endif; ?>
        <?php if ($feed['hasMore']): ?>
          <a class="btn btn--ghost" href="blog.php?before=<?= (int) $feed['nextBefore'] ?>#feed">Cargar más publicaciones</a>
        <?php endif; ?>
      </div>
    </section>
    <aside class="stack">
      <?php if ($user): ?>
        <div class="panel">
          <h2>Agregar amigo</h2>
          <form method="post" action="blog.php" class="auth-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_friend">
            <div class="field">
              <label class="field__label" for="friend-username">Usuario</label>
              <input type="text" id="friend-username" name="username" maxlength="30" required placeholder="Nombre de usuario">
            </div>
            <button class="btn btn--primary" type="submit">Enviar solicitud</button>
          </form>
        </div>
        <div class="panel stack" id="solicitudes">
          <h2>Solicitudes</h2>
          <?php foreach ($pendingReqs as $r): $av = $r['avatar_path'] ? 'avatar.php?id=' . (int) $r['uid'] : 'media/img/icon.webp'; ?>
            <div class="friend-row">
              <div class="friend-row__left"><img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44"><strong><?= e((string) $r['username']) ?></strong></div>
              <div class="inline-actions">
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>"><button class="btn btn--primary btn--sm" type="submit">Aceptar</button></form>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="decline"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit">Rechazar</button></form>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (!$pendingReqs): ?><p class="muted">Sin solicitudes pendientes.</p><?php endif; ?>
        </div>
        <div class="panel stack" id="amigos">
          <h2>Amigos</h2>
          <?php foreach ($friendRows as $f): $av = $f['avatar_path'] ? 'avatar.php?id=' . (int) $f['id'] : 'media/img/icon.webp'; ?>
            <div class="friend-row">
              <div class="friend-row__left"><img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44"><span><?= e((string) $f['username']) ?></span></div>
              <a class="btn btn--ghost btn--sm" href="chat.php?friend=<?= (int) $f['id'] ?>" data-chat-open data-chat-friend="<?= (int) $f['id'] ?>">Chatear</a>
            </div>
          <?php endforeach; ?>
          <?php if (!$friendRows): ?><p class="muted">Aún no tienes amigos agregados.</p><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="panel stack">
          <h2>Participá</h2>
          <p class="muted">El blog es público para leer. Para publicar, agregar amigos y chatear necesitás una cuenta.</p>
          <a class="btn btn--primary" href="login.php?mode=register&amp;next=blog.php">Crear cuenta</a>
          <a class="btn btn--ghost" href="login.php?next=blog.php">Iniciar sesión</a>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</main>
<?php if ($hasImages): ?>
  <dialog class="lightbox" data-lightbox-dialog aria-label="Imagen ampliada">
    <button type="button" class="lightbox__close" data-lightbox-close aria-label="Cerrar imagen ampliada">✕</button>
    <img data-lightbox-img src="media/img/icon.webp" alt="">
  </dialog>
<?php endif; ?>
</body>
</html>
