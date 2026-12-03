// Menú móvil, accesibilidad y año del footer.

const body = document.body;
const navbar = document.querySelector('.navbar');
const menuToggle = document.querySelector('.menu-toggle');
const menuIcon = document.querySelector('.menu-toggle__icon');
const brand = document.querySelector('.brand');
const a11yToggle = document.querySelector('.a11y-toggle');
const a11yPanel = document.querySelector('.a11y-panel');
const userMenu = document.querySelector('[data-user-menu]');
const userMenuTrigger = document.querySelector('#user-menu-trigger');
const userMenuPanel = document.querySelector('#user-menu-panel');
const year = document.querySelector('#year');

const A11Y_KEY = 'game-sa-a11y';
const defaults = {
    contrast: false,
    dark: false,
    reduceMotion: false,
    fontSize: 'normal', // normal | large | xlarge
    readableFont: false,
    highlightLinks: false,
    spacing: false,
};

function systemPrefersDark() {
    return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
}

function freshA11y() {
    return { ...defaults, dark: systemPrefersDark() };
}

function loadA11y() {
    try {
        const raw = localStorage.getItem(A11Y_KEY);
        if (!raw) return freshA11y();
        return { ...freshA11y(), ...JSON.parse(raw) };
    } catch {
        return freshA11y();
    }
}

function saveA11y(state) {
    try { localStorage.setItem(A11Y_KEY, JSON.stringify(state)); } catch {}
}

const a11y = loadA11y();

function applyA11y() {
    body.classList.toggle('a11y-contrast', !!a11y.contrast);
    body.classList.toggle('a11y-dark', !!a11y.dark);
    body.classList.toggle('a11y-reduce-motion', !!a11y.reduceMotion);
    body.classList.toggle('a11y-readable-font', !!a11y.readableFont);
    body.classList.toggle('a11y-highlight-links', !!a11y.highlightLinks);
    body.classList.toggle('a11y-spacing', !!a11y.spacing);

    const root = document.documentElement;
    root.classList.toggle('a11y-text-large', a11y.fontSize === 'large');
    root.classList.toggle('a11y-text-xlarge', a11y.fontSize === 'xlarge');

    a11yPanel?.querySelectorAll('[data-a11y]').forEach((el) => {
        const key = el.dataset.a11y;
        if (el.type === 'checkbox') el.checked = !!a11y[key];
        if (el.tagName === 'SELECT') el.value = a11y[key];
    });
}

function setMenu(open) {
    if (!navbar || !menuToggle) return;
    navbar.classList.toggle('is-open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    if (menuIcon) menuIcon.textContent = open ? '✕' : '☰';
}

function setA11yPanel(open) {
    if (!a11yPanel || !a11yToggle) return;
    a11yPanel.hidden = !open;
    a11yToggle.setAttribute('aria-expanded', String(open));
    a11yToggle.setAttribute('aria-pressed', String(open));
}

function setUserMenu(open) {
    if (!userMenu || !userMenuTrigger || !userMenuPanel) return;
    userMenuPanel.hidden = !open;
    userMenuTrigger.setAttribute('aria-expanded', String(open));
}

menuToggle?.addEventListener('click', () => {
    setA11yPanel(false);
    setUserMenu(false);
    const open = !navbar.classList.contains('is-open');
    setMenu(open);
    if (open) {
        requestAnimationFrame(() => navbar?.querySelector('a')?.focus());
    }
});

navbar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
brand?.addEventListener('click', () => setMenu(false));

a11yToggle?.addEventListener('click', () => {
    setMenu(false);
    setUserMenu(false);
    setA11yPanel(a11yPanel?.hidden !== false);
});

userMenuTrigger?.addEventListener('click', () => {
    setMenu(false);
    setA11yPanel(false);
    setUserMenu(userMenuPanel?.hidden !== false);
});

userMenuPanel?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setUserMenu(false)));

document.addEventListener('click', (e) => {
    if (!a11yPanel || !userMenuPanel) return;
    const target = e.target;
    if (!a11yPanel.hidden && !a11yPanel.contains(target) && !a11yToggle?.contains(target)) setA11yPanel(false);
    if (!userMenuPanel.hidden && !userMenuPanel.contains(target) && !userMenu?.contains(target)) setUserMenu(false);
});

window.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const menuWasOpen = !!navbar?.classList.contains('is-open');
    const a11yWasOpen = !!a11yPanel && !a11yPanel.hidden;
    const userWasOpen = !!userMenuPanel && !userMenuPanel.hidden;
    if (!menuWasOpen && !a11yWasOpen && !userWasOpen) return;

    setMenu(false);
    setA11yPanel(false);
    setUserMenu(false);

    if (menuWasOpen) menuToggle?.focus();
    else if (a11yWasOpen) a11yToggle?.focus();
    else if (userWasOpen) userMenuTrigger?.focus();
});

window.matchMedia('(min-width: 1241px)').addEventListener('change', (event) => {
    if (event.matches) { setMenu(false); setUserMenu(false); }
});

a11yPanel?.addEventListener('change', (e) => {
    const t = e.target;
    if (!(t instanceof HTMLElement) || !t.dataset.a11y) return;
    const key = t.dataset.a11y;
    if (t.type === 'checkbox') a11y[key] = t.checked;
    if (t.tagName === 'SELECT') a11y[key] = t.value;
    if (key === 'dark' && a11y.dark) a11y.contrast = false;
    if (key === 'contrast' && a11y.contrast) a11y.dark = false;
    saveA11y(a11y);
    applyA11y();
});

a11yPanel?.querySelector('[data-a11y-reset]')?.addEventListener('click', () => {
    Object.assign(a11y, freshA11y());
    saveA11y(a11y);
    applyA11y();
});

applyA11y();

const heroVideo = document.querySelector('[data-hero-video]');
const mediaFrame = document.querySelector('[data-media-frame]');
const mediaVideo = document.querySelector('[data-media-video]');
const mediaToggle = document.querySelector('[data-media-toggle]');
const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

const reduceMotion = () => motionQuery.matches || body.classList.contains('a11y-reduce-motion');
let mediaPausedByUser = false;

function playVideo(video) {
    if (!(video instanceof HTMLVideoElement) || reduceMotion()) return;
    video.muted = true;
    const started = video.play();
    if (started && typeof started.catch === 'function') started.catch(() => {});
}

function pauseVideo(video) {
    if (video instanceof HTMLVideoElement) video.pause();
}

function setMediaPaused(paused) {
    mediaPausedByUser = paused;
    mediaFrame?.classList.toggle('is-paused', paused);
    mediaToggle?.setAttribute('aria-pressed', String(paused));
    if (mediaToggle) mediaToggle.textContent = paused ? 'Reanudar vista previa' : 'Pausar vista previa';
    if (paused) pauseVideo(mediaVideo);
    else playVideo(mediaVideo);
}

function syncVideosWithMotion() {
    if (reduceMotion()) {
        pauseVideo(heroVideo);
        pauseVideo(mediaVideo);
        return;
    }
    playVideo(heroVideo);
    if (!mediaPausedByUser) playVideo(mediaVideo);
}

mediaToggle?.addEventListener('click', () => {
    setMediaPaused(mediaToggle.getAttribute('aria-pressed') !== 'true');
});

motionQuery.addEventListener('change', syncVideosWithMotion);
new MutationObserver(syncVideosWithMotion).observe(body, {
    attributes: true,
    attributeFilter: ['class'],
});

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        pauseVideo(heroVideo);
        pauseVideo(mediaVideo);
    } else {
        syncVideosWithMotion();
    }
});

syncVideosWithMotion();

const invalidField = document.querySelector('[aria-invalid="true"]');
const autofocusTarget = invalidField || document.querySelector('[data-autofocus]');
if (autofocusTarget instanceof HTMLElement) {
    autofocusTarget.focus();
}

if (year) year.textContent = new Date().getFullYear();
