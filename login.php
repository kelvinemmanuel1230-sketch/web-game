<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

secure_session_start();

if (current_user()) {
    redirect('/dashboard.php');
}

$next = sanitize_next($_GET['next'] ?? $_POST['next'] ?? '/dashboard.php');
$mode = ($_GET['mode'] ?? '') === 'register' || ($_POST['mode'] ?? '') === 'register' ? 'register' : 'login';
$errors = [];
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $mode = ($_POST['mode'] ?? '') === 'register' ? 'register' : 'login';

    if ($mode === 'register') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password_confirm'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_-]{3,30}$/', $username)) {
            $fieldErrors['username'] = 'El usuario debe tener 3-30 caracteres: letras, números, _ o -.';
        }
        if (strlen($password) < 8) {
            $fieldErrors['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (strlen($password) > 72) {
            $fieldErrors['password'] = 'La contraseña es demasiado larga.';
        }
        if ($password !== $password2) {
            $fieldErrors['password_confirm'] = 'Las contraseñas no coinciden.';
        }

        $errors = array_values($fieldErrors);

        if (!$errors) {
            $existingUser = find_user_by_username($username);
            if ($existingUser) {
                $fieldErrors['username'] = 'Ese nombre de usuario ya está en uso. Prueba otro o inicia sesión.';
                $errors[] = $fieldErrors['username'];
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $stmt = db()->prepare('INSERT INTO users (username, password_hash, is_active, last_login_at) VALUES (?, ?, 1, NOW())');
                    $stmt->execute([$username, $hash]);
                    $userId = (int) db()->lastInsertId();
                    $stmt = db()->prepare('SELECT last_login_at FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$userId]);
                    $_SESSION['previous_login_at'] = $stmt->fetchColumn() ?: null;
                    login_user($userId);
                    $_SESSION['just_registered'] = true;
                    redirect($next);
                } catch (Throwable $e) {
                    $errors[] = 'No se pudo completar el registro. Inténtalo de nuevo.';
                }
            }
        }
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $errors[] = 'Credenciales inválidas.';
        } else {
            $user = find_user_by_username($username);
            $ok = $user && (int) $user['is_active'] === 1 && password_verify($password, (string) $user['password_hash']);
            if (!$ok) {
                $errors[] = 'Credenciales inválidas.';
            } else {
                if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $upd->execute([$newHash, (int) $user['id']]);
                }
                $_SESSION['previous_login_at'] = $user['last_login_at'] ?? null;
                unset($_SESSION['just_registered']);
                $upd = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
                $upd->execute([(int) $user['id']]);
                login_user((int) $user['id']);
                redirect($next);
            }
        }
    }
}

$hideAuthCta = true;

$loginCredentialError = $mode === 'login' && (bool) $errors;
$usernameDesc = array_values(array_filter([
    $mode === 'register' ? 'username-hint' : null,
    isset($fieldErrors['username']) ? 'username-error' : null,
    $loginCredentialError ? 'form-errors' : null,
]));
$passwordDesc = array_values(array_filter([
    $mode === 'register' ? 'password-hint' : null,
    isset($fieldErrors['password']) ? 'password-error' : null,
    $loginCredentialError ? 'form-errors' : null,
]));
$confirmDesc = array_values(array_filter([
    isset($fieldErrors['password_confirm']) ? 'password-confirm-error' : null,
]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Crea tu cuenta gratuita para probar el prototipo de Scarf Rise. Sin correo: solo usuario y contraseña.">
    <title>Entrar o crear cuenta | Scarf Rise</title>
    <link rel="icon" type="image/svg+xml" href="media/svg/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="styles/style.css">
    <script src="scripts/main.js" defer></script>
</head>
<body>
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
            <a href="play.php">Jugar</a>
        </nav>
        <?php require __DIR__ . '/includes/user_bar.php'; ?>
    </header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>

    <main id="contenido" tabindex="-1" class="section auth-page">
        <div class="auth-shell">
            <div class="section__head auth-head">
                <p class="eyebrow">Acceso anticipado</p>
                <h1><?= $mode === 'register' ? 'Crear cuenta' : 'Iniciar sesión' ?></h1>
                <p class="section__lead">
                    <?= $mode === 'register'
                        ? 'Crea tu cuenta gratuita para probar el prototipo de Scarf Rise.'
                        : 'Entra en tu cuenta para volver al prototipo de Scarf Rise.' ?>
                </p>
            </div>

            <nav class="auth-tabs" aria-label="Tipo de acceso">
                <a class="auth-tab <?= $mode === 'login' ? 'is-active' : '' ?>" href="login.php?mode=login&next=<?= e(urlencode($next)) ?>" <?= $mode === 'login' ? 'aria-current="page"' : '' ?>>Iniciar sesión</a>
                <a class="auth-tab <?= $mode === 'register' ? 'is-active' : '' ?>" href="login.php?mode=register&next=<?= e(urlencode($next)) ?>" <?= $mode === 'register' ? 'aria-current="page"' : '' ?>>Crear cuenta</a>
            </nav>

            <?php if ($errors): ?>
                <div class="notice notice--error" id="form-errors" role="alert" aria-live="assertive" tabindex="-1" data-autofocus>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="login.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="mode" value="<?= e($mode) ?>">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <div class="field<?= (isset($fieldErrors['username']) || $loginCredentialError) ? ' field--error' : '' ?>">
                    <label class="field__label" for="username">Usuario</label>
                    <input type="text" id="username" name="username" autocomplete="username" maxlength="30" spellcheck="false" autocapitalize="none" <?= $mode === 'register' ? 'minlength="3" pattern="[A-Za-z0-9_-]{3,30}"' : '' ?> <?= $usernameDesc ? 'aria-describedby="' . e(implode(' ', $usernameDesc)) . '"' : '' ?> <?= (isset($fieldErrors['username']) || $loginCredentialError) ? 'aria-invalid="true"' : '' ?> required value="<?= e((string) ($_POST['username'] ?? '')) ?>">
                    <?php if ($mode === 'register'): ?>
                        <small class="field__hint" id="username-hint">3-30 caracteres: letras, números, _ o -.</small>
                    <?php endif; ?>
                    <?php if (isset($fieldErrors['username'])): ?>
                        <small class="field__error" id="username-error"><?= e($fieldErrors['username']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="field<?= (isset($fieldErrors['password']) || $loginCredentialError) ? ' field--error' : '' ?>">
                    <label class="field__label" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" <?= $mode === 'register' ? 'minlength="8" maxlength="72"' : '' ?> <?= $passwordDesc ? 'aria-describedby="' . e(implode(' ', $passwordDesc)) . '"' : '' ?> <?= (isset($fieldErrors['password']) || $loginCredentialError) ? 'aria-invalid="true"' : '' ?> required>
                    <?php if ($mode === 'register'): ?>
                        <small class="field__hint" id="password-hint">Mínimo 8 caracteres.</small>
                    <?php endif; ?>
                    <?php if (isset($fieldErrors['password'])): ?>
                        <small class="field__error" id="password-error"><?= e($fieldErrors['password']) ?></small>
                    <?php endif; ?>
                </div>

                <?php if ($mode === 'register'): ?>
                    <div class="field<?= isset($fieldErrors['password_confirm']) ? ' field--error' : '' ?>">
                        <label class="field__label" for="password_confirm">Confirmar contraseña</label>
                        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" <?= $confirmDesc ? 'aria-describedby="' . e(implode(' ', $confirmDesc)) . '"' : '' ?> <?= isset($fieldErrors['password_confirm']) ? 'aria-invalid="true"' : '' ?> required>
                        <?php if (isset($fieldErrors['password_confirm'])): ?>
                            <small class="field__error" id="password-confirm-error"><?= e($fieldErrors['password_confirm']) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <button class="btn btn--primary btn--lg auth-submit" type="submit">
                    <?= $mode === 'register' ? 'Crear cuenta' : 'Entrar' ?>
                </button>
            </form>
            <p class="play__note auth-note">Acceso anticipado gratuito. Sin correo: solo usuario y contraseña.</p>
            <p class="auth-back"><a href="index.php">← Volver al inicio</a></p>
        </div>
    </main>
</body>
</html>
