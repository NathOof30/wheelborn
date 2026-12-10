import { audio } from './audio-manager';
import { burstGoldenConfetti } from './game-feel';
import { trackRingTicks } from './wheel-ticks';

const flippedKeys = new Set();

const tooltipState = {
    anchor: null,
    pinned: false,
};

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

const getTooltipEl = () => document.getElementById('codex-tooltip-portal');

export const hideCodexTooltip = () => {
    const tip = getTooltipEl();
    if (tooltipState.anchor) {
        tooltipState.anchor.classList.remove('is-tooltip-open');
    }
    tooltipState.anchor = null;
    tooltipState.pinned = false;
    if (!tip) return;
    tip.classList.remove('is-visible', 'is-below', 'is-unstable', 'is-lucky', 'is-power');
    tip.hidden = true;
};

const positionTooltip = (anchor, tip) => {
    const rect = anchor.getBoundingClientRect();
    const tipRect = tip.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const pad = 12;
    const gap = 10;

    let top = rect.top - tipRect.height - gap;
    let placeBelow = false;
    if (top < pad) {
        top = rect.bottom + gap;
        placeBelow = true;
    }
    if (placeBelow && top + tipRect.height > vh - pad) {
        top = Math.max(pad, vh - tipRect.height - pad);
    }

    const anchorCenter = rect.left + rect.width / 2;
    let left = anchorCenter - tipRect.width / 2;
    left = Math.max(pad, Math.min(vw - tipRect.width - pad, left));

    const arrowOffset = Math.max(18, Math.min(tipRect.width - 18, anchorCenter - left));
    tip.classList.toggle('is-below', placeBelow);
    tip.style.left = `${Math.round(left)}px`;
    tip.style.top = `${Math.round(top)}px`;
    tip.style.setProperty('--arrow-left', `${Math.round(arrowOffset)}px`);
};

const showCodexTooltip = (anchor, pinned = false) => {
    const tip = getTooltipEl();
    if (!tip || !anchor) return;

    const title = anchor.getAttribute('data-tooltip-title') || '';
    const desc = anchor.getAttribute('data-tooltip-desc') || '';
    const eyebrow = anchor.getAttribute('data-tooltip-eyebrow') || '';
    const tone = anchor.getAttribute('data-tooltip-tone') || 'default';
    const hex = anchor.getAttribute('data-tooltip-hex') || '';
    if (!title && !desc) return;

    if (tooltipState.anchor && tooltipState.anchor !== anchor) {
        tooltipState.anchor.classList.remove('is-tooltip-open');
    }
    tooltipState.anchor = anchor;
    tooltipState.pinned = pinned;
    anchor.classList.add('is-tooltip-open');

    tip.classList.remove('is-visible', 'is-below', 'is-unstable', 'is-lucky', 'is-power');
    if (tone === 'unstable') tip.classList.add('is-unstable');
    else if (tone === 'lucky') tip.classList.add('is-lucky');
    else if (tone === 'power') tip.classList.add('is-power');

    if (hex) {
        tip.style.setProperty('--tooltip-accent', hex);
    } else {
        tip.style.removeProperty('--tooltip-accent');
    }

    tip.innerHTML = `
        ${eyebrow ? `<span class="codex-tooltip-eyebrow">${escapeHtml(eyebrow)}</span>` : ''}
        <strong class="codex-tooltip-title">${escapeHtml(title)}</strong>
        ${desc ? `<div class="codex-tooltip-divider"></div><p class="codex-tooltip-desc">${escapeHtml(desc)}</p>` : ''}
        <span class="codex-tooltip-arrow" aria-hidden="true"></span>
    `;
    tip.hidden = false;
    positionTooltip(anchor, tip);
    void tip.offsetWidth;
    tip.classList.add('is-visible');
};

const applyFlipAttributes = (card, flipped) => {
    card.classList.toggle('is-flipped', flipped);
    const front = card.querySelector('.folio-face--front');
    const back = card.querySelector('.folio-face--back');

    if (front) {
        front.setAttribute('aria-hidden', flipped ? 'true' : 'false');
        front.inert = flipped;
        front.querySelectorAll('button, a, [tabindex]').forEach((el) => {
            el.setAttribute('tabindex', flipped ? '-1' : '0');
        });
    }
    if (back) {
        back.setAttribute('aria-hidden', flipped ? 'false' : 'true');
        back.inert = !flipped;
        back.querySelectorAll('button, a, [tabindex]').forEach((el) => {
            el.setAttribute('tabindex', flipped ? '0' : '-1');
        });
    }
};

const cardKeyOf = (card) => card.getAttribute('data-folio-key') || card.getAttribute('data-folio-id') || '';

const toggleFolioFlip = (card) => {
    if (!card) return;
    hideCodexTooltip();
    const flipped = !card.classList.contains('is-flipped');
    const key = cardKeyOf(card);
    if (key) {
        if (flipped) flippedKeys.add(key);
        else flippedKeys.delete(key);
    }
    applyFlipAttributes(card, flipped);
};

export const restoreFlippedCards = () => {
    if (flippedKeys.size === 0) return;
    document.querySelectorAll('.folio-card').forEach((card) => {
        const key = cardKeyOf(card);
        if (key && flippedKeys.has(key) && !card.classList.contains('is-flipped')) {
            applyFlipAttributes(card, true);
        }
    });
};

let initialized = false;

export const initCodexUi = () => {
    if (initialized) return;
    initialized = true;

    document.addEventListener('click', (e) => {
        if (tooltipState.pinned && tooltipState.anchor && !tooltipState.anchor.contains(e.target)) {
            hideCodexTooltip();
        }

        const tooltipTapTarget = e.target.closest?.('[data-no-flip][data-tooltip-title]');
        if (tooltipTapTarget) {
            e.stopPropagation();
            const hiddenFace = tooltipTapTarget.closest('.folio-face[aria-hidden="true"]');
            if (hiddenFace) return;
            if (tooltipState.anchor === tooltipTapTarget && tooltipState.pinned) {
                hideCodexTooltip();
            } else {
                showCodexTooltip(tooltipTapTarget, true);
            }
            return;
        }

        const card = e.target.closest?.('.folio-card');
        if (!card) return;
        if (e.target.closest('button, a, input, select, textarea, label, [data-no-flip]')) {
            return;
        }
        toggleFolioFlip(card);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            hideCodexTooltip();
            return;
        }
        if ((e.key === 'Enter' || e.key === ' ') && e.target instanceof Element && e.target.classList.contains('folio-card')) {
            e.preventDefault();
            toggleFolioFlip(e.target);
        }
    });

    document.addEventListener('mouseover', (e) => {
        const target = e.target.closest?.('[data-tooltip-title]');
        if (!target || target === tooltipState.anchor) return;
        if (target.closest('.folio-face[aria-hidden="true"]')) return;
        showCodexTooltip(target, false);
    });

    document.addEventListener('mouseout', (e) => {
        const target = e.target.closest?.('[data-tooltip-title]');
        if (!target || target !== tooltipState.anchor || tooltipState.pinned) return;
        const related = e.relatedTarget;
        if (related && target.contains(related)) return;
        hideCodexTooltip();
    });

    document.addEventListener('focusin', (e) => {
        const target = e.target.closest?.('[data-tooltip-title]');
        if (!target) return;
        if (target.closest('.folio-face[aria-hidden="true"]')) return;
        showCodexTooltip(target, false);
    });

    document.addEventListener('focusout', (e) => {
        const target = e.target.closest?.('[data-tooltip-title]');
        if (!target || target !== tooltipState.anchor) return;
        hideCodexTooltip();
    });

    window.addEventListener('scroll', hideCodexTooltip, { passive: true });
    window.addEventListener('resize', hideCodexTooltip, { passive: true });
    document.addEventListener('livewire:navigating', () => hideCodexTooltip());
    document.addEventListener('livewire:navigated', () => {
        hideCodexTooltip();
        flippedKeys.clear();
    });

    const hookLivewire = () => {
        if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;

        window.Livewire.hook('morph.updating', ({ el, toEl }) => {
            if (el instanceof Element && toEl instanceof Element && el.classList.contains('folio-card')) {
                const key = cardKeyOf(el);
                if (el.classList.contains('is-flipped') || (key && flippedKeys.has(key))) {
                    applyFlipAttributes(toEl, true);
                }
            }
        });

        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                queueMicrotask(() => {
                    restoreFlippedCards();
                    if (tooltipState.anchor && !document.contains(tooltipState.anchor)) {
                        hideCodexTooltip();
                    }
                });
            });
        });
    };

    if (window.Livewire) {
        hookLivewire();
    } else {
        document.addEventListener('livewire:init', hookLivewire, { once: true });
    }
};

/* ==========================================================================
   VOLVELLE ARCANIQUE ALPINE (Races -> pause -> Armes -> pause -> Pouvoirs)
   ========================================================================== */

const polarToCartesian = (cx, cy, r, degFromTop) => {
    const rad = ((degFromTop - 90) * Math.PI) / 180;
    return {
        x: cx + r * Math.cos(rad),
        y: cy + r * Math.sin(rad),
    };
};

const annularSectorPath = (cx, cy, rInner, rOuter, startDeg, endDeg) => {
    const span = endDeg - startDeg;
    const largeArc = span > 180 ? 1 : 0;
    const p1 = polarToCartesian(cx, cy, rOuter, startDeg);
    const p2 = polarToCartesian(cx, cy, rOuter, endDeg);
    const p3 = polarToCartesian(cx, cy, rInner, endDeg);
    const p4 = polarToCartesian(cx, cy, rInner, startDeg);

    return [
        `M ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`,
        `A ${rOuter} ${rOuter} 0 ${largeArc} 1 ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`,
        `L ${p3.x.toFixed(2)} ${p3.y.toFixed(2)}`,
        `A ${rInner} ${rInner} 0 ${largeArc} 0 ${p4.x.toFixed(2)} ${p4.y.toFixed(2)}`,
        'Z',
    ].join(' ');
};

export function codexVolvelle(config = {}) {
    return {
        wheels: config.wheels || {},
        icons: config.icons || { races: {}, weapons: {}, powers: {} },
        pigments: config.pigments || {},
        powerSigils: config.powerSigils || {},
        rotations: {
            race: Number(config.initialRotations?.race ?? 0),
            weapon: Number(config.initialRotations?.weapon ?? 0),
            power: Number(config.initialRotations?.power ?? 0),
        },
        ringSignatures: { race: '', weapon: '', power: '' },
        activeRing: null,
        stepState: {
            race: config.initialSteps?.race || null,
            weapon: config.initialSteps?.weapon || null,
            power: config.initialSteps?.power || null,
        },
        assembly: {
            phase: 'idle',
            reveal: null,
            showRace: false,
            showWeapon: false,
            weaponDissolved: false,
            showPower: false,
            showRarity: false,
            impactPulse: false,
            rarityShake: false,
        },
        animating: false,
        finishSent: false,
        timers: [],
        tickStops: [],
        boundHandlers: null,
        prefersReducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,

        init() {
            this.hydrateBootConfig();
            this.drawAllRings();
            this.applyInstantRotations();

            const onSpin = (ev) => {
                const detail = Array.isArray(ev.detail) ? (ev.detail[0] || {}) : (ev.detail || {});
                this.runSequence(detail);
            };

            const onReset = () => {
                this.clearTimers();
                this.clearVfx();
                this.activeRing = null;
                this.animating = false;
                this.finishSent = false;
                this.stepState = { race: null, weapon: null, power: null };
                this.resetAssembly(null);
            };

            const onSyncSteps = (ev) => {
                const detail = Array.isArray(ev.detail) ? (ev.detail[0] || {}) : (ev.detail || {});
                this.clearTimers();
                this.clearVfx();
                this.activeRing = null;
                this.animating = false;
                this.finishSent = false;
                this.resetAssembly(null);

                if (detail.steps) {
                    this.stepState = {
                        race: detail.steps.race || null,
                        weapon: detail.steps.weapon || null,
                        power: detail.steps.power || null,
                    };
                }
                if (detail.rotations) {
                    this.rotations = {
                        race: Number(detail.rotations.race ?? this.rotations.race),
                        weapon: Number(detail.rotations.weapon ?? this.rotations.weapon),
                        power: Number(detail.rotations.power ?? this.rotations.power),
                    };
                    this.applyInstantRotations();
                }
            };

            this.boundHandlers = { onSpin, onReset, onSyncSteps };
            window.addEventListener('codex-volvelle-spin', onSpin);
            window.addEventListener('codex-volvelle-reset', onReset);
            window.addEventListener('codex-volvelle-sync-steps', onSyncSteps);
        },

        hydrateBootConfig() {
            const el = this.$refs.bootConfig;
            if (!el || !el.textContent) return;

            try {
                const boot = JSON.parse(el.textContent);
                if (boot.wheels) this.wheels = boot.wheels;
                if (boot.icons) this.icons = boot.icons;
                if (boot.pigments) this.pigments = boot.pigments;
                if (boot.powerSigils) this.powerSigils = boot.powerSigils;
                if (boot.initialRotations) {
                    this.rotations = {
                        race: Number(boot.initialRotations.race ?? 0),
                        weapon: Number(boot.initialRotations.weapon ?? 0),
                        power: Number(boot.initialRotations.power ?? 0),
                    };
                }
                if (boot.initialSteps) {
                    this.stepState = {
                        race: boot.initialSteps.race || null,
                        weapon: boot.initialSteps.weapon || null,
                        power: boot.initialSteps.power || null,
                    };
                }
            } catch (_err) {
                // Keep defaults if boot JSON is unavailable.
            }
        },

        destroy() {
            this.clearTimers();
            this.clearVfx();
            if (this.boundHandlers) {
                window.removeEventListener('codex-volvelle-spin', this.boundHandlers.onSpin);
                window.removeEventListener('codex-volvelle-reset', this.boundHandlers.onReset);
                window.removeEventListener('codex-volvelle-sync-steps', this.boundHandlers.onSyncSteps);
                this.boundHandlers = null;
            }
        },

        clearTimers() {
            this.timers.forEach((id) => window.clearTimeout(id));
            this.timers = [];
            this.tickStops.forEach((stop) => stop());
            this.tickStops = [];
        },

        /** T5.2 : un clac à chaque secteur qui passe sous le repère pendant que l'anneau tourne. */
        listenTicks(el, segments, durationMs) {
            if (this.prefersReducedMotion) return;
            this.tickStops.push(trackRingTicks(el, segments, durationMs, () => audio.play('wheel-tick')));
        },

        schedule(fn, delay) {
            const id = window.setTimeout(fn, delay);
            this.timers.push(id);
            return id;
        },

        resetAssembly(reveal) {
            this.assembly = {
                phase: reveal ? 'spinning_race' : 'idle',
                reveal,
                showRace: false,
                showWeapon: false,
                weaponDissolved: false,
                showPower: false,
                showRarity: false,
                impactPulse: false,
                rarityShake: false,
            };
        },

        preloadLayers(layers) {
            if (!layers || !layers.has_portrait) return;
            [layers.race, layers.base_weapon, layers.aura].forEach((url) => {
                if (!url) return;
                const img = new Image();
                img.decoding = 'async';
                img.src = url;
            });
        },

        clearVfx() {
            if (this.$refs.incantVfx) {
                this.$refs.incantVfx.innerHTML = '';
            }
        },

        pulseImpact() {
            if (this.prefersReducedMotion) return;
            this.assembly.impactPulse = false;
            this.$nextTick(() => {
                this.assembly.impactPulse = true;
                this.schedule(() => {
                    this.assembly.impactPulse = false;
                }, 320);
            });
        },

        spawnAmbientDust() {
            if (this.prefersReducedMotion || !this.$refs.incantVfx) return;
            const host = this.$refs.incantVfx;
            for (let i = 0; i < 8; i++) {
                const mote = document.createElement('span');
                mote.className = 'incant-dust-mote';
                mote.style.left = `${14 + Math.random() * 72}%`;
                mote.style.bottom = `${8 + Math.random() * 24}%`;
                mote.style.setProperty('--mote-delay', `${(Math.random() * 0.9).toFixed(2)}s`);
                mote.style.setProperty('--mote-drift', `${((Math.random() - 0.5) * 28).toFixed(1)}px`);
                host.appendChild(mote);
                this.schedule(() => mote.remove(), 2600);
            }
        },

        spawnShockwave(color, variant = 'normal') {
            if (this.prefersReducedMotion || !this.$refs.incantVfx) return;
            const ring = document.createElement('span');
            ring.className = `incant-shockwave incant-shockwave--${variant}`;
            ring.style.setProperty('--vfx-color', color);
            this.$refs.incantVfx.appendChild(ring);
            this.schedule(() => ring.remove(), 750);
        },

        spawnForgeSlash(color) {
            if (this.prefersReducedMotion || !this.$refs.incantVfx) return;
            const slash = document.createElement('span');
            slash.className = 'incant-forge-slash';
            slash.style.setProperty('--vfx-color', color);
            this.$refs.incantVfx.appendChild(slash);
            this.schedule(() => slash.remove(), 520);
        },

        spawnSparks(color, count = 12, spread = 78) {
            if (this.prefersReducedMotion || !this.$refs.incantVfx) return;
            const host = this.$refs.incantVfx;
            for (let i = 0; i < count; i++) {
                const spark = document.createElement('span');
                spark.className = 'incant-spark';
                const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.4;
                const dist = spread * (0.55 + Math.random() * 0.55);
                const dx = Math.cos(angle) * dist;
                const dy = Math.sin(angle) * dist;
                spark.style.setProperty('--vfx-color', color);
                spark.style.setProperty('--spark-x', `${dx.toFixed(1)}px`);
                spark.style.setProperty('--spark-y', `${dy.toFixed(1)}px`);
                spark.style.setProperty('--spark-size', `${(3.5 + Math.random() * 3.5).toFixed(1)}px`);
                host.appendChild(spark);
                this.schedule(() => spark.remove(), 700);
            }
        },

        resolveIcon(category, id) {
            const cat = this.icons[category] || {};
            return cat[id] || { type: 'svg', viewBox: '0 0 48 48', markup: '' };
        },

        renderSectorIcon(category, id, x, y, midDeg, size, iconColor) {
            const icon = this.resolveIcon(category, id);
            const half = (size / 2).toFixed(2);
            if (icon.type === 'image' && icon.url) {
                const bgRadius = (size * 0.62).toFixed(2);
                const clipAttr = [25, 30, 34].includes(size) ? ` clip-path="url(#volvelle-clip-${size})"` : '';
                return `
                    <g transform="translate(${x.toFixed(1)} ${y.toFixed(1)}) rotate(${midDeg.toFixed(1)})">
                        <circle cx="0" cy="0" r="${bgRadius}" fill="rgba(245,237,216,0.92)" stroke="#4A3618" stroke-width="0.9"/>
                        <image href="${escapeHtml(icon.url)}" x="-${half}" y="-${half}" width="${size}" height="${size}" preserveAspectRatio="xMidYMid meet"${clipAttr}/>
                    </g>
                `;
            }

            const scale = (size / 48).toFixed(4);
            return `
                <g transform="translate(${x.toFixed(1)} ${y.toFixed(1)}) rotate(${midDeg.toFixed(1)}) translate(-${half} -${half}) scale(${scale})" style="color:${iconColor};">
                    ${icon.markup || ''}
                </g>
            `;
        },

        ringSignature(segments) {
            if (!Array.isArray(segments)) return '';
            return segments.map((s) => `${s.id}:${s.start}:${s.end}`).join('|');
        },

        drawRing(el, key, category, segments, rInner, rOuter, options = {}) {
            if (!el || !Array.isArray(segments) || segments.length === 0) return;

            const sig = this.ringSignature(segments);
            if (this.ringSignatures[key] === sig && el.childElementCount > 0) {
                return;
            }
            this.ringSignatures[key] = sig;

            const cx = 250;
            const cy = 250;
            let svgMarkup = '';

            segments.forEach((seg, idx) => {
                const startDeg = Number(seg.start ?? 0);
                const endDeg = Number(seg.end ?? 0);
                const midDeg = startDeg + (endDeg - startDeg) / 2;
                const path = annularSectorPath(cx, cy, rInner, rOuter, startDeg, endDeg);
                const fill = options.fillFor ? options.fillFor(seg, idx) : (idx % 2 === 0 ? '#EFE4CC' : '#DFCFAF');
                const iconColor = options.iconFor ? options.iconFor(seg, idx) : '#2A1D11';
                const rMid = (rInner + rOuter) / 2;
                const pos = polarToCartesian(cx, cy, rMid, midDeg);
                const iconSize = options.iconSize || 28;

                svgMarkup += `<g><title>${escapeHtml(seg.name || seg.id)}</title>`;
                svgMarkup += `<path d="${path}" fill="${fill}" stroke="#4A3618" stroke-width="1.15"/>`;
                svgMarkup += this.renderSectorIcon(category, seg.id, pos.x, pos.y, midDeg, iconSize, iconColor);
                svgMarkup += '</g>';
            });

            el.innerHTML = svgMarkup;
        },

        drawAllRings() {
            this.drawRing(this.$refs.ringPowers, 'power', 'powers', this.wheels.power?.segments || [], 184, 242, {
                fillFor: (seg) => this.pigments[seg.id]?.pigment_hex || '#6B4A2A',
                iconFor: () => '#FBF2DC',
                iconSize: 25,
            });
            this.drawRing(this.$refs.ringWeapons, 'weapon', 'weapons', this.wheels.weapon?.segments || [], 126, 184, {
                fillFor: (_seg, i) => (i % 2 === 0 ? '#F3E8D0' : '#E0D0AE'),
                iconFor: () => '#2A1D11',
                iconSize: 34,
            });
            this.drawRing(this.$refs.ringRaces, 'race', 'races', this.wheels.race?.segments || [], 66, 126, {
                fillFor: (_seg, i) => (i % 2 === 0 ? '#E9DBBE' : '#D9C8A2'),
                iconFor: () => '#2A1D11',
                iconSize: 30,
            });
        },

        applyInstantRotations() {
            const pairs = [
                [this.$refs.ringRaces, this.rotations.race],
                [this.$refs.ringWeapons, this.rotations.weapon],
                [this.$refs.ringPowers, this.rotations.power],
            ];
            pairs.forEach(([el, deg]) => {
                if (!el) return;
                el.style.transitionDuration = '0ms';
                el.style.transform = `rotate(${deg}deg)`;
            });
        },

        applySpin(el, deg, durationMs, easing) {
            if (!el) return;
            if (el.style.transitionDuration === '0ms') {
                void el.getBoundingClientRect();
            }
            el.style.transitionDuration = this.prefersReducedMotion ? '1ms' : `${durationMs}ms`;
            el.style.transitionTimingFunction = easing;
            el.style.transform = `rotate(${deg}deg)`;
        },

        finishReveal() {
            if (this.finishSent) return;
            this.finishSent = true;
            this.clearTimers();
            this.activeRing = null;
            this.animating = false;
            if (this.$wire && typeof this.$wire.finishSpin === 'function') {
                this.$wire.finishSpin();
            }
        },

        skipSequence() {
            if (!this.animating && !this.assembly.reveal) return;
            this.clearTimers();
            this.clearVfx();
            this.applyInstantRotations();

            const reveal = this.assembly.reveal;
            if (reveal) {
                this.stepState = {
                    race: reveal.race || null,
                    weapon: reveal.weapon || null,
                    power: reveal.power || null,
                };
                this.assembly.showRace = true;
                this.assembly.showWeapon = true;
                this.assembly.weaponDissolved = Boolean(reveal.layers?.is_invisibility);
                this.assembly.showPower = true;
                this.assembly.showRarity = true;
                this.assembly.phase = 'rarity_climax';
            }

            this.finishReveal();
        },

        runSequence(detail) {
            this.clearTimers();
            this.clearVfx();
            this.finishSent = false;

            if (detail.wheels) {
                this.wheels = detail.wheels;
                this.drawAllRings();
            }

            const targets = detail.rotations || {};
            const reveal = detail.reveal || {};
            const isMythic = reveal.power_tier === 'mythic' || reveal.power?.tier === 'mythic';
            const rarityKey = reveal.rarity?.key || 'common';
            const powerHex = reveal.power?.pigment_hex || '#B8923A';
            const sealHex = reveal.rarity?.seal_hex || '#6B4A2A';

            const durRace = this.prefersReducedMotion ? 30 : 1000;
            const pause1 = this.prefersReducedMotion ? 15 : 210;
            const durWeapon = this.prefersReducedMotion ? 30 : 1050;
            const pause2 = this.prefersReducedMotion ? 15 : 240;
            const durPower = this.prefersReducedMotion ? 30 : (isMythic ? 1600 : 1280);
            const settlePad = this.prefersReducedMotion ? 10 : 50;
            const climaxDelay = this.prefersReducedMotion ? 15 : 260;
            const rarityHoldMap = { common: 520, rare: 640, epic: 760, legendary: 900 };
            const rarityHold = this.prefersReducedMotion ? 25 : (rarityHoldMap[rarityKey] || 560);

            this.animating = true;
            this.stepState = { race: null, weapon: null, power: null };
            this.resetAssembly(reveal);
            this.preloadLayers(reveal.layers);

            this.$nextTick(() => this.spawnAmbientDust());

            const targetRace = Number(targets.race ?? this.rotations.race);
            const targetWeapon = Number(targets.weapon ?? this.rotations.weapon);
            const targetPower = Number(targets.power ?? this.rotations.power);

            this.activeRing = 'race';
            this.rotations.race = targetRace;
            this.applySpin(this.$refs.ringRaces, targetRace, durRace, 'cubic-bezier(0.16, 0.84, 0.22, 1)');
            this.listenTicks(this.$refs.ringRaces, this.wheels.race?.segments, durRace);

            const tRaceDone = durRace + settlePad;
            const tWeaponStart = tRaceDone + pause1;
            const tWeaponDone = tWeaponStart + durWeapon + settlePad;
            const tPowerStart = tWeaponDone + pause2;
            const tPowerDone = tPowerStart + durPower + settlePad;
            const tRarityClimax = tPowerDone + climaxDelay;
            const tFinish = tRarityClimax + rarityHold;

            this.schedule(() => {
                this.activeRing = null;
                this.stepState.race = reveal.race || null;
                this.assembly.showRace = true;
                this.assembly.phase = 'race_locked';
                audio.play('ring-lock');
                this.pulseImpact();
                this.spawnShockwave('#C49A3A', 'normal');
                this.spawnSparks('#DFC06E', 10, 74);
            }, tRaceDone);

            this.schedule(() => {
                this.activeRing = 'weapon';
                this.assembly.phase = 'spinning_weapon';
                this.rotations.weapon = targetWeapon;
                this.applySpin(this.$refs.ringWeapons, targetWeapon, durWeapon, 'cubic-bezier(0.16, 0.84, 0.22, 1)');
                this.listenTicks(this.$refs.ringWeapons, this.wheels.weapon?.segments, durWeapon);
            }, tWeaponStart);

            this.schedule(() => {
                this.activeRing = null;
                this.stepState.weapon = reveal.weapon || null;
                this.assembly.showWeapon = true;
                this.assembly.phase = 'weapon_locked';
                audio.play('ring-lock', { rate: 0.93 });
                this.pulseImpact();
                this.spawnForgeSlash('#E8C973');
                this.spawnSparks('#DFC06E', 12, 82);
            }, tWeaponDone);

            this.schedule(() => {
                this.activeRing = 'power';
                this.assembly.phase = 'spinning_power';
                this.rotations.power = targetPower;
                const powerEase = isMythic
                    ? 'cubic-bezier(0.08, 0.90, 0.14, 1)'
                    : 'cubic-bezier(0.14, 0.84, 0.20, 1)';
                this.applySpin(this.$refs.ringPowers, targetPower, durPower, powerEase);
                this.listenTicks(this.$refs.ringPowers, this.wheels.power?.segments, durPower);
            }, tPowerStart);

            this.schedule(() => {
                this.activeRing = null;
                this.stepState.power = reveal.power || null;
                this.assembly.showPower = true;
                this.assembly.phase = 'power_locked';
                audio.play('ring-lock', { rate: 0.85 });
                if (reveal.layers?.is_invisibility) {
                    this.assembly.weaponDissolved = true;
                }
                this.pulseImpact();
                this.spawnShockwave(powerHex, isMythic ? 'grand' : 'normal');
                this.spawnSparks(powerHex, isMythic ? 20 : 14, 92);

                if ((reveal.synergy?.count || 0) > 0) {
                    const synColor = reveal.synergy.has_unstable ? '#8A1A14' : '#DFC06E';
                    this.spawnSparks(synColor, 10, 68);
                }

                if (!this.prefersReducedMotion && window.innerWidth <= 1080 && this.$refs.ritualStage) {
                    this.$refs.ritualStage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, tPowerDone);

            this.schedule(() => {
                this.assembly.showRarity = true;
                this.assembly.phase = 'rarity_climax';
                audio.play(`reveal-${rarityKey}`);

                // T5.3 : pluie de lumière dorée pour une Légendaire ou un Super Spin 10/10
                if (rarityKey === 'legendary') {
                    burstGoldenConfetti(72);
                } else if (reveal.is_lucky_spin) {
                    burstGoldenConfetti(44);
                }

                if (rarityKey === 'legendary') {
                    this.assembly.rarityShake = true;
                    this.spawnShockwave('#DFC06E', 'grand');
                    this.schedule(() => this.spawnShockwave('#B8923A', 'grand'), 160);
                    this.spawnSparks('#F0CC6B', 26, 108);
                    this.schedule(() => { this.assembly.rarityShake = false; }, 520);
                } else if (rarityKey === 'epic') {
                    this.assembly.rarityShake = true;
                    this.spawnShockwave(sealHex, 'grand');
                    this.spawnSparks('#B8923A', 18, 96);
                    this.schedule(() => { this.assembly.rarityShake = false; }, 420);
                } else if (rarityKey === 'rare') {
                    this.spawnShockwave(sealHex, 'normal');
                    this.spawnSparks('#4B66B8', 14, 86);
                } else {
                    this.spawnShockwave(sealHex, 'normal');
                    this.spawnSparks('#B8923A', 8, 64);
                }
            }, tRarityClimax);

            this.schedule(() => {
                this.finishReveal();
            }, tFinish);

            // Watchdog if background tab throttles timers
            this.schedule(() => {
                this.finishReveal();
            }, Math.max(tFinish + 2500, 9500));
        },

        assemblyStatusLabel() {
            const r = this.assembly.reveal;
            switch (this.assembly.phase) {
                case 'race_locked':
                    return `Race · ${r?.race?.name || ''}`;
                case 'spinning_weapon':
                    return 'Les roues tournent · Arme...';
                case 'weapon_locked':
                    return `Arme · ${r?.weapon?.name || ''}`;
                case 'spinning_power':
                    return 'Les roues tournent · Pouvoir...';
                case 'power_locked':
                    return `Pouvoir · ${r?.power?.name || ''}`;
                case 'rarity_climax':
                    return `Sceau ${r?.rarity?.label || ''} !`;
                default:
                    return 'Les roues tournent...';
            }
        },

        assemblyPowerSigilHtml() {
            const power = this.assembly.reveal?.power;
            if (!power || !power.id) return '';
            const markup = this.powerSigils[power.id] || '';
            if (!markup) return '';
            const hex = escapeHtml(power.pigment_hex || '#6B4A2A');
            return `<svg class="codex-sigil-watermark incant-sigil-svg" viewBox="0 0 120 120" style="color:${hex};" aria-hidden="true">${markup}</svg>`;
        },

        stepIconHtml(category, id, label) {
            if (!id) return '?';
            const icon = this.resolveIcon(category, id);
            if (icon.type === 'image' && icon.url) {
                return `<img class="seq-svg" src="${escapeHtml(icon.url)}" alt="${escapeHtml(label || id)}" loading="lazy">`;
            }
            return `<svg class="seq-svg" viewBox="${escapeHtml(icon.viewBox || '0 0 48 48')}" aria-hidden="true">${icon.markup || ''}</svg>`;
        },
    };
}
