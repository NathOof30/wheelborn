/**
 * T5.2 : « clac » mécanique de la Roue. Pendant qu'un anneau tourne (transition CSS), on lit son angle à chaque image
 * et on appelle `onTick` chaque fois qu'une frontière de secteur passe sous le repère : les clacs ralentissent
 * naturellement avec la roue.
 */

/** Angle courant (en degrés) d'un élément tourné par `transform: rotate()`, y compris en pleine transition. */
function currentAngle(el) {
    const transform = window.getComputedStyle(el).transform;
    const match = transform && transform.match(/^matrix\(([^)]+)\)$/);
    if (!match) return 0;

    const [a, b] = match[1].split(',').map(Number);

    return (Math.atan2(b, a) * 180) / Math.PI;
}

/** Indice du secteur placé sous le repère (en haut de la roue). */
function sectorUnderPointer(angle, starts) {
    const local = (((-angle) % 360) + 360) % 360;

    return starts.filter((start) => start <= local).length % starts.length;
}

/**
 * Suit un anneau pendant `durationMs` et renvoie une fonction qui arrête le suivi.
 *
 * @param {HTMLElement|SVGElement} el
 * @param {Array<{start: number}>} segments
 */
export function trackRingTicks(el, segments, durationMs, onTick) {
    if (!el || !Array.isArray(segments) || segments.length < 2) {
        return () => {};
    }

    const starts = segments.map((segment) => Number(segment.start ?? 0)).sort((a, b) => a - b);
    const endsAt = performance.now() + durationMs + 80;
    let previous = null;
    let frame = null;

    const step = (now) => {
        const sector = sectorUnderPointer(currentAngle(el), starts);
        if (previous !== null && sector !== previous) {
            onTick();
        }
        previous = sector;

        frame = now < endsAt ? window.requestAnimationFrame(step) : null;
    };

    frame = window.requestAnimationFrame(step);

    return () => {
        if (frame !== null) {
            window.cancelAnimationFrame(frame);
            frame = null;
        }
    };
}
