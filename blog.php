<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
$user = require_login();
$uid = (int)$user['id'];
$errors = [];
$ok = null;

function is_friend(PDO $db, int $a, int $b): bool {
    $q = $db->prepare("SELECT 1 FROM friend_requests WHERE status='accepted' AND ((requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?)) LIMIT 1");
    $q->execute([$a,$b,$b,$a]);
    return (bool)$q->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string)($_POST['action'] ?? '');
    $pdo = db();
    if ($action === 'post') {
        $body = trim((string)($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 1000) $errors[] = 'La publicación debe tener entre 1 y 1000 caracteres.';
        if (!$errors) {
            $pdo->prepare('INSERT INTO posts (user_id, body) VALUES (?, ?)')->execute([$uid, $body]);
            $ok = 'Publicación creada.';
        }
    } elseif ($action === 'add_friend') {
        $target = trim((string)($_POST['username'] ?? ''));
        $stmt = $pdo->prepare('SELECT id, username FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$target]);
        $other = $stmt->fetch();
        if (!$other || (int)$other['id'] === $uid) {
            $errors[] = 'No se pudo enviar la solicitud.';
        } else {
            $oid = (int)$other['id'];
            $stmt = $pdo->prepare('SELECT id, requester_id, addressee_id, status FROM friend_requests WHERE (requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?) LIMIT 1');
            $stmt->execute([$uid,$oid,$oid,$uid]);
            $fr = $stmt->fetch();
            if (!$fr) {
                $pdo->prepare('INSERT INTO friend_requests (requester_id, addressee_id, status) VALUES (?, ?, "pending")')->execute([$uid,$oid]);
                $ok = 'Solicitud enviada.';
            } elseif ($fr['status'] === 'pending' && (int)$fr['addressee_id'] === $uid) {
                $pdo->prepare('UPDATE friend_requests SET status="accepted" WHERE id=?')->execute([(int)$fr['id']]);
                $ok = 'Solicitud aceptada.';
            } elseif ($fr['status'] === 'accepted') {
                $ok = 'Ya sois amigos.';
            } else {
                $errors[] = 'Ya existe una solicitud pendiente.';
            }
        }
    } elseif ($action === 'accept' || $action === 'decline') {
        $rid = (int)($_POST['request_id'] ?? 0);
        $status = $action === 'accept' ? 'accepted' : 'declined';
        $pdo->prepare('UPDATE friend_requests SET status=? WHERE id=? AND addressee_id=? AND status="pending"')->execute([$status, $rid, $uid]);
        $ok = $action === 'accept' ? 'Solicitud aceptada.' : 'Solicitud rechazada.';
    }
}

$pdo = db();
$feed = $pdo->prepare("SELECT p.id, p.body, p.created_at, u.id AS uid, u.username, u.avatar_path
  FROM posts p JOIN users u ON u.id=p.user_id
  WHERE p.user_id = ? OR p.user_id IN (
    SELECT CASE WHEN requester_id=? THEN addressee_id ELSE requester_id END
    FROM friend_requests WHERE status='accepted' AND (requester_id=? OR addressee_id=?)
  )
  ORDER BY p.created_at DESC LIMIT 30");
$feed->execute([$uid,$uid,$uid,$uid]);
$posts = $feed->fetchAll();

$pending = $pdo->prepare("SELECT fr.id, u.username, u.id AS uid, u.avatar_path FROM friend_requests fr JOIN users u ON u.id=fr.requester_id WHERE fr.addressee_id=? AND fr.status='pending' ORDER BY fr.created_at DESC");
$pending->execute([$uid]);
$pendingReqs = $pending->fetchAll();

$friends = $pdo->prepare("SELECT u.id, u.username, u.avatar_path FROM friend_requests fr
  JOIN users u ON u.id = CASE WHEN fr.requester_id=? THEN fr.addressee_id ELSE fr.requester_id END
  WHERE fr.status='accepted' AND (fr.requester_id=? OR fr.addressee_id=?) ORDER BY u.username");
$friends->execute([$uid,$uid,$uid]);
$friendRows = $friends->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Blog | GAME-SA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="styles/style.css"><script src="scripts/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="top-bar">
  <a class="brand" href="dashboard.php"><span class="brand__mark" aria-hidden="true">◆</span><span class="brand__name">GAME-SA</span><span class="brand__home" aria-hidden="true">Inicio</span></a>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú"><span class="menu-toggle__icon" aria-hidden="true">☰</span><span class="menu-toggle__text">Menú</span></button>
  <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
    <a href="blog.php" aria-current="page">Blog</a><a href="profile.php">Perfil</a><a href="contact.php">Contacto</a>
  </nav>
  <?php require __DIR__ . '/includes/user_bar.php'; ?>
</header>
<main id="contenido" tabindex="-1" class="page-shell">
  <?php if ($ok): ?><div class="notice" role="status"><?= e($ok) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="notice notice--error" role="alert"><ul><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="grid-2">
    <section class="stack">
      <div class="panel">
        <p class="eyebrow">Blog</p><h1>Comunidad</h1>
        <form method="post" action="blog.php" class="auth-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="post">
          <label class="field"><span>¿Qué estás creando?</span><textarea name="body" maxlength="1000" required placeholder="Escribe algo para ti y tus amigos..."></textarea></label>
          <button class="btn btn--primary" type="submit">Publicar</button>
        </form>
      </div>
      <div class="panel stack">
        <h2>Feed</h2>
        <?php foreach ($posts as $p): $av = $p['avatar_path'] ? 'avatar.php?id='.(int)$p['uid'] : 'media/img/icon.webp'; ?>
          <article class="post">
            <div class="post__meta"><img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44"><strong><?= e((string)$p['username']) ?></strong><span><?= e((string)$p['created_at']) ?></span></div>
            <div class="post__body"><?= e((string)$p['body']) ?></div>
          </article>
        <?php endforeach; ?>
        <?php if (!$posts): ?><p class="muted">Aún no hay publicaciones. Sé el primero.</p><?php endif; ?>
      </div>
    </section>
    <aside class="stack">
      <div class="panel">
        <h2>Agregar amigo</h2>
        <form method="post" action="blog.php" class="auth-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_friend">
          <label class="field"><span>Usuario</span><input type="text" name="username" maxlength="30" required placeholder="Nombre de usuario"></label>
          <button class="btn btn--primary" type="submit">Enviar solicitud</button>
        </form>
      </div>
      <div class="panel stack" id="solicitudes">
        <h2>Solicitudes</h2>
        <?php foreach ($pendingReqs as $r): $av = $r['avatar_path'] ? 'avatar.php?id='.(int)$r['uid'] : 'media/img/icon.webp'; ?>
          <div class="friend-row">
            <div class="friend-row__left"><img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44"><strong><?= e((string)$r['username']) ?></strong></div>
            <div class="inline-actions">
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><button class="btn btn--primary btn--sm" type="submit">Aceptar</button></form>
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="decline"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit">Rechazar</button></form>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$pendingReqs): ?><p class="muted">Sin solicitudes pendientes.</p><?php endif; ?>
      </div>
      <div class="panel stack" id="amigos">
        <h2>Amigos</h2>
        <?php foreach ($friendRows as $f): $av = $f['avatar_path'] ? 'avatar.php?id='.(int)$f['id'] : 'media/img/icon.webp'; ?>
          <div class="friend-row"><div class="friend-row__left"><img class="avatar avatar--sm" src="<?= e($av) ?>" alt="" width="44" height="44"><span><?= e((string)$f['username']) ?></span></div></div>
        <?php endforeach; ?>
        <?php if (!$friendRows): ?><p class="muted">Aún no tienes amigos agregados.</p><?php endif; ?>
      </div>
    </aside>
  </div>
</main>
</body>
</html>
