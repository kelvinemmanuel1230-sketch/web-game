<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

secure_session_start();
$user = current_user();
$playNext = '/play.php';
$registerUrl = 'login.php?mode=register&next=' . urlencode($playNext);
$loginUrl = 'login.php?next=' . urlencode($playNext);
$authNext = $playNext;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Scarf Rise es un prototipo de metroidvania 2D de plataformas en un mundo digital. Un virus ha robado el color de su pueblo. Gratis en el navegador.">
    <title>Scarf Rise — prototipo de metroidvania 2D | GAME-SA</title>
    <link rel="icon" type="image/svg+xml" href="media/svg/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="styles/style.css">
    <script src="scripts/main.js" defer></script>
</head>
<body class="landing-page">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>

    <header class="top-bar">
        <a class="brand" href="#inicio" aria-label="Proyecto GAME-SA, ir al inicio">
            <span class="brand__mark" aria-hidden="true">◆</span>
            <span class="brand__name">GAME-SA</span>
            <span class="brand__home" aria-hidden="true">Inicio</span>
        </a>

        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menú">
            <span class="menu-toggle__icon" aria-hidden="true">☰</span>
            <span class="menu-toggle__text">Menú</span>
        </button>

        <nav class="navbar" id="menu-principal" aria-label="Navegación principal">
            <a href="#premisa">Historia</a>
            <a href="#el-juego">El prototipo</a>
            <a href="#como-empezar">Cómo empezar</a>
            <a href="#quienes-somos">Equipo</a>
            <a href="contact.php">Contacto</a>
        </nav>

        <?php require __DIR__ . '/includes/user_bar.php'; ?>

    </header>
<?php require __DIR__ . '/includes/chat_widget.php'; ?>

    <main id="contenido" tabindex="-1">
        <section class="hero landing-hero" id="inicio">
            <video class="hero__video" data-hero-video autoplay muted loop playsinline preload="metadata" poster="media/video/screencast-hero-poster.webp" aria-hidden="true" tabindex="-1">
                <source src="media/video/Screencast_20261203_081630.webm" type="video/webm">
            </video>
            <div class="hero__inner">
                <div class="hero__copy">
                    <p class="eyebrow">GAME-SA presenta · Prototipo de metroidvania 2D</p>

                    <div class="hero__title">
                        <img class="hero__logo" src="media/svg/logo.svg" alt="" width="128" height="128" decoding="async">
                        <h1>Scarf Rise</h1>
                    </div>

                    <p class="hero__lead">
                        Scarf vuelve de un viaje y encuentra su pueblo sin color: un virus
                        informático lo ha dejado sin vida. Con un pincel gigante y un collar
                        que lo vuelve invisible, tendrá que devolverle el color.
                    </p>

                    <ul class="hero__chips" aria-label="Información del prototipo">
                        <li>Gratis</li>
                        <li>En el navegador</li>
                        <li>Primera versión · v0.0.1</li>
                    </ul>

                    <div class="hero__actions">
                        <?php if ($user): ?>
                            <a class="btn btn--primary btn--lg" href="play.php">Volver al juego</a>
                            <a class="btn btn--ghost" href="dashboard.php">Mi inicio</a>
                        <?php else: ?>
                            <a class="btn btn--primary btn--lg" href="<?= e($registerUrl) ?>">Crear cuenta y jugar</a>
                            <a class="btn btn--ghost" href="<?= e($loginUrl) ?>">Ya tengo cuenta</a>
                        <?php endif; ?>
                    </div>

                    <p class="hero__note">
                        <?= $user ? 'Sesión activa: vuelve al prototipo cuando quieras.' : 'Sin correo: solo usuario y contraseña.' ?>
                    </p>
                </div>

                <div class="hero__media">
                    <figure class="media-frame" data-media-frame>
                        <div class="media-frame__stage">
                            <video class="media-frame__video" data-media-video autoplay muted loop playsinline preload="metadata" width="480" height="270" poster="media/video/screencast-preview-poster.webp" aria-label="Vista previa del prototipo Scarf Rise">
                                <source src="media/video/Screencast_20261203_081725.webm" type="video/webm">
                            </video>
                            <img class="media-frame__still" src="media/video/screencast-preview-poster.webp" alt="Vista previa del prototipo Scarf Rise" width="480" height="270" decoding="async">
                        </div>
                        <figcaption>Vista previa del prototipo</figcaption>
                        <span class="media-frame__tag" aria-hidden="true">v0.0.1</span>
                        <button class="media-frame__toggle" type="button" data-media-toggle aria-pressed="false">Pausar vista previa</button>
                    </figure>
                    <p class="hero__disclaimer">Prototipo en desarrollo: la historia, las mecánicas y el contenido pueden cambiar.</p>
                </div>
            </div>
        </section>

        <section class="section premise" id="premisa">
            <div class="section__head">
                <p class="eyebrow">La premisa</p>
                <h2>Un pueblo sin color</h2>
                <p class="section__lead">
                    Scarf vuelve a casa y lo encuentra todo gris. Un virus informático ha
                    consumido el color y la vida de su mundo.
                </p>
            </div>

            <ol class="beats">
                <li class="beat">
                    <span class="beat__num">01</span>
                    <h3>Scarf vuelve de un viaje</h3>
                    <p>Regresa a casa después de un tiempo fuera y espera encontrar todo como lo dejó.</p>
                </li>
                <li class="beat">
                    <span class="beat__num">02</span>
                    <h3>Su pueblo ya no tiene color</h3>
                    <p>Un virus informático lo ha infectado y lo ha dejado prácticamente sin vida.</p>
                </li>
                <li class="beat">
                    <span class="beat__num">03</span>
                    <h3>Un pincel y un collar</h3>
                    <p>Encuentra un pincel gigante que usa como herramienta y arma, y un collar que lo vuelve invisible.</p>
                </li>
            </ol>
        </section>

        <section class="section prototype" id="el-juego">
            <div class="section__head">
                <p class="eyebrow">El prototipo</p>
                <h2>Qué estamos construyendo</h2>
                <p class="section__lead">
                    Primera versión jugable de un metroidvania 2D de plataformas en un mundo digital.
                </p>
            </div>

            <div class="feature-grid">
                <article class="feature-card">
                    <span class="feature-card__icon" aria-hidden="true">▣</span>
                    <h3>Exploración metroidvania</h3>
                    <p>Explora, vuelve sobre tus pasos y abre nuevas zonas en un mundo conectado.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-card__icon" aria-hidden="true">✎</span>
                    <h3>Pincel</h3>
                    <p>La herramienta y el arma de Scarf para abrirse camino.</p>
                </article>
                <article class="feature-card">
                    <span class="feature-card__icon" aria-hidden="true">◌</span>
                    <h3>Collar</h3>
                    <p>Una herramienta que  lo ayudará a recuperar el color.</p>
                </article>
            </div>

            <ul class="prototype__meta" aria-label="Detalles del prototipo">
                <li>Se juega con teclado</li>
                <li>Primera versión v0.0.1</li>
                <li>Gratis en el navegador</li>
            </ul>

            <div class="prototype__cta">
                <?php if ($user): ?>
                    <a class="btn btn--primary" href="play.php">Volver al juego</a>
                <?php else: ?>
                    <a class="btn btn--primary" href="<?= e($registerUrl) ?>">Crear cuenta y jugar</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="section steps" id="como-empezar">
            <div class="section__head">
                <p class="eyebrow">Cómo empezar</p>
                <h2>De la cuenta al juego en tres pasos</h2>
                <p class="section__lead">Sin descargas, sin correo y sin complicaciones.</p>
            </div>

            <ol class="steps__grid">
                <li class="step">
                    <span class="step__num" aria-hidden="true">01</span>
                    <h3>Crea tu cuenta</h3>
                    <p>Sin correo: solo usuario y contraseña.</p>
                </li>
                <li class="step">
                    <span class="step__num" aria-hidden="true">02</span>
                    <h3>Abre el juego</h3>
                    <p>Se juega en el navegador, sin descargas.</p>
                </li>
                <li class="step">
                    <span class="step__num" aria-hidden="true">03</span>
                    <h3>Prueba el prototipo</h3>
                    <p>Explora, devuelve el color y cuéntanos qué mejorar.</p>
                </li>
            </ol>
        </section>

        <section class="section team" id="quienes-somos">
            <div class="section__head">
                <p class="eyebrow">El equipo</p>
                <h2>Quiénes somos</h2>
                <p class="section__lead">
                    Dos personas, una misma pasión: crear un juego que la gente quiera jugar.
                </p>
            </div>

            <div class="team__grid">
                <article class="card">
                    <div class="card__banner" aria-hidden="true"></div>
                    <div class="card__body">
                        <div class="card__top">
                            <img class="card__avatar" src="media/img/icon.webp" alt="Retrato de Jorge C. D." width="480" height="600" loading="lazy" decoding="async">
                            <div class="card__identity">
                                <h3 class="card__name">Jorge C. D.</h3>
                                <p class="card__role">Diseño gráfico · Sprites</p>
                            </div>
                        </div>
                        <p class="card__bio">
                            Responsable del apartado visual de Scarf Rise: diseño gráfico,
                            sprites y otros elementos del juego.
                        </p>
                        <ul class="card__tags" aria-label="Áreas de Jorge">
                            <li>Diseño gráfico</li>
                            <li>Sprites</li>
                            <li>Arte 2D</li>
                        </ul>
                    </div>
                </article>

                <article class="card">
                    <div class="card__banner" aria-hidden="true"></div>
                    <div class="card__body">
                        <div class="card__top">
                            <img class="card__avatar" src="media/img/kelvin.webp" alt="Retrato de Kelvin Encarnación" width="800" height="800" loading="lazy" decoding="async">
                            <div class="card__identity">
                                <h3 class="card__name">Kelvin Encarnación</h3>
                                <p class="card__role">Desarrollador · Game Dev</p>
                            </div>
                        </div>
                        <p class="card__bio">
                            Programación del juego y de la web, del píxel al código.
                        </p>
                        <ul class="card__tags" aria-label="Áreas de Kelvin">
                            <li>Programación</li>
                            <li>Game dev</li>
                            <li>Web</li>
                        </ul>
                    </div>
                </article>
            </div>
        </section>

        <section class="section closing" id="jugar">
            <div class="cta-band">
                <img class="cta-band__logo" src="media/svg/logo.svg" alt="" width="128" height="128" decoding="async">
                <div class="cta-band__copy">
                    <p class="eyebrow">Acceso anticipado</p>
                    <h2><?= $user ? 'El prototipo te está esperando' : '¿Listo para probar la primera versión?' ?></h2>
                    <p>
                        <?= $user
                            ? 'Vuelve al juego y sigue explorando el mundo de Scarf.'
                            : 'Crea tu cuenta gratis y juega directamente en el navegador.' ?>
                    </p>
                </div>
                <div class="cta-band__actions">
                    <?php if ($user): ?>
                        <a class="btn btn--primary" href="play.php">Volver al juego</a>
                        <a class="btn btn--ghost" href="dashboard.php">Mi inicio</a>
                    <?php else: ?>
                        <a class="btn btn--primary" href="<?= e($registerUrl) ?>">Crear cuenta y jugar</a>
                        <a class="btn btn--ghost" href="<?= e($loginUrl) ?>">Ya tengo cuenta</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer" id="contacto">
        <div class="footer__inner">
            <div class="footer__brand-block">
                <p class="footer__brand">GAME-SA</p>
                <p class="footer__tagline">
                    Creamos videojuegos y páginas web con estilo propio, un píxel a la vez.
                </p>
            </div>
            <nav class="footer__nav" aria-label="Navegación del pie de página">
                <a href="#inicio">Inicio</a>
                <a href="#premisa">Historia</a>
                <a href="#el-juego">El prototipo</a>
                <a href="#quienes-somos">Equipo</a>
                <a href="contact.php">Contacto</a>
                <?php if (!$user): ?>
                    <a href="<?= e($registerUrl) ?>">Crear cuenta</a>
                <?php endif; ?>
            </nav>
        </div>
        <p class="footer__legal">© <span id="year">2026</span> Proyecto GAME-SA. Hecho con mucho café y píxeles.</p>
    </footer>
</body>
</html>
