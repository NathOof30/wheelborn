/**
 * T5.3 : micro-animations de « game feel » partagées (confettis de lumière dorée).
 * Pur DOM + CSS (voir resources/css/app.css), sans dépendance externe.
 */

const CONFETTI_PALETTE = ['#F0CC6B', '#DFC06E', '#FFF1C2', '#B8923A', '#FFE08A'];
const CONFETTI_LIFETIME_MS = 2600;

export function prefersReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

/**
 * Éclatement de particules de lumière dorée sur tout l'écran.
 * `count` règle l'intensité : ~70 pour une Légendaire, ~45 pour un Super Spin.
 * Ne fait rien si l'utilisateur a demandé à réduire les animations.
 */
export function burstGoldenConfetti(count = 60) {
    if (prefersReducedMotion() || !document.body) {
        return;
    }

    const layer = document.createElement('div');
    layer.className = 'golden-confetti-layer';
    layer.setAttribute('aria-hidden', 'true');

    for (let i = 0; i < count; i++) {
        const piece = document.createElement('span');
        const isGlint = i % 3 === 0;

        piece.className = isGlint ? 'golden-confetti golden-confetti--glint' : 'golden-confetti';
        piece.style.setProperty('--confetti-x', `${(Math.random() * 100).toFixed(1)}vw`);
        piece.style.setProperty('--confetti-drift', `${((Math.random() - 0.5) * 26).toFixed(1)}vw`);
        piece.style.setProperty('--confetti-spin', `${Math.round((Math.random() - 0.5) * 900)}deg`);
        piece.style.setProperty('--confetti-size', `${(isGlint ? 5 : 6 + Math.random() * 6).toFixed(1)}px`);
        piece.style.setProperty('--confetti-delay', `${(Math.random() * 0.35).toFixed(2)}s`);
        piece.style.setProperty('--confetti-duration', `${(1.6 + Math.random() * 0.8).toFixed(2)}s`);
        piece.style.setProperty('--confetti-color', CONFETTI_PALETTE[i % CONFETTI_PALETTE.length]);
        layer.appendChild(piece);
    }

    document.body.appendChild(layer);
    window.setTimeout(() => layer.remove(), CONFETTI_LIFETIME_MS + 400);
}
