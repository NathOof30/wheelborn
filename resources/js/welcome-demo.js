import { audio } from './audio-manager';
import { burstGoldenConfetti, prefersReducedMotion } from './game-feel';
import { trackRingTicks } from './wheel-ticks';

const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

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

const weightedPick = (items) => {
    const total = items.reduce((sum, item) => sum + Math.max(0, Number(item.weight || 0)), 0);
    if (total <= 0) return items[0];

    let cursor = Math.random() * total;
    for (const item of items) {
        cursor -= Math.max(0, Number(item.weight || 0));
        if (cursor <= 0) return item;
    }

    return items[items.length - 1];
};

const initAudioToggle = () => {
    const btn = document.querySelector('[data-welcome-sfx-toggle]');
    if (!btn) return;

    const iconOn = btn.querySelector('[data-sfx-on]');
    const iconOff = btn.querySelector('[data-sfx-off]');

    const sync = (enabled) => {
        const label = enabled ? 'Couper les effets sonores' : 'Activer les effets sonores';
        btn.classList.toggle('is-on', enabled);
        btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
        if (iconOn) {
            iconOn.toggleAttribute('hidden', !enabled);
            iconOn.style.display = enabled ? '' : 'none';
        }
        if (iconOff) {
            iconOff.toggleAttribute('hidden', enabled);
            iconOff.style.display = enabled ? 'none' : '';
        }
    };

    sync(audio.isEnabled());
    audio.onChange(sync);

    btn.addEventListener('click', () => {
        audio.setEnabled(!audio.isEnabled());
        audio.play('ui-toggle');
    });
};

const initScrollReveal = () => {
    const targets = Array.from(document.querySelectorAll('[data-welcome-reveal]'));
    if (targets.length === 0) return;

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    document.documentElement.classList.add('welcome-reveal-ready');

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
    );

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.96) {
            el.classList.add('is-revealed');
        } else {
            observer.observe(el);
        }
    });
};

const initCardMicroTilt = () => {
    if (prefersReducedMotion()) return;
    if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    document.querySelectorAll('.welcome-card-tilt').forEach((wrapper) => {
        const card = wrapper.querySelector('.folio-card');
        if (!card) return;

        let lastFlipped = card.classList.contains('is-flipped');
        let flipGuardTimer = null;

        const resetTilt = () => {
            wrapper.classList.remove('is-tilting');
            wrapper.style.setProperty('--tilt-x', '0deg');
            wrapper.style.setProperty('--tilt-y', '0deg');
        };

        const syncFlipped = () => {
            const flipped = card.classList.contains('is-flipped');
            wrapper.classList.toggle('has-flipped', flipped);
            if (flipped !== lastFlipped) {
                lastFlipped = flipped;
                resetTilt();
                wrapper.classList.add('is-flipping');
                if (flipGuardTimer !== null) {
                    window.clearTimeout(flipGuardTimer);
                }
                flipGuardTimer = window.setTimeout(() => {
                    wrapper.classList.remove('is-flipping');
                    flipGuardTimer = null;
                }, 580);
            } else if (flipped) {
                resetTilt();
            }
        };

        syncFlipped();

        const observer = new MutationObserver(syncFlipped);
        observer.observe(card, { attributes: true, attributeFilter: ['class'] });

        wrapper.addEventListener('pointermove', (event) => {
            if (card.classList.contains('is-flipped') || wrapper.classList.contains('is-flipping')) {
                resetTilt();
                return;
            }

            const rect = wrapper.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;

            const nx = (event.clientX - rect.left) / rect.width - 0.5;
            const ny = (event.clientY - rect.top) / rect.height - 0.5;
            const tiltX = Math.max(-4, Math.min(4, -ny * 8));
            const tiltY = Math.max(-4, Math.min(4, nx * 8));

            wrapper.classList.add('is-tilting');
            wrapper.style.setProperty('--tilt-x', `${tiltX.toFixed(2)}deg`);
            wrapper.style.setProperty('--tilt-y', `${tiltY.toFixed(2)}deg`);
        });

        wrapper.addEventListener('pointerleave', resetTilt);
        wrapper.addEventListener('pointercancel', resetTilt);
    });
};

const initMiniVolvelle = () => {
    const dataEl = document.getElementById('welcome-volvelle-data');
    if (!dataEl || !dataEl.textContent) return;

    let data;
    try {
        data = JSON.parse(dataEl.textContent);
    } catch {
        return;
    }

    const ringPower = document.querySelector('[data-demo-ring="power"]');
    const ringWeapon = document.querySelector('[data-demo-ring="weapon"]');
    const ringRace = document.querySelector('[data-demo-ring="race"]');
    const glowPower = document.querySelector('[data-demo-glow="power"]');
    const glowWeapon = document.querySelector('[data-demo-glow="weapon"]');
    const glowRace = document.querySelector('[data-demo-glow="race"]');
    const spinBtn = document.querySelector('[data-demo-spin-btn]');
    const folioEl = document.querySelector('[data-demo-folio]');

    if (!ringPower || !ringWeapon || !ringRace || !spinBtn || !folioEl) return;

    const statusEl = folioEl.querySelector('[data-demo-status]');
    const rarityEl = folioEl.querySelector('[data-demo-rarity]');
    const sigilEl = folioEl.querySelector('[data-demo-sigil]');
    const dollEl = folioEl.querySelector('[data-demo-doll]');
    const layerRace = folioEl.querySelector('[data-demo-layer="race"]');
    const layerWeapon = folioEl.querySelector('[data-demo-layer="weapon"]');
    const layerAura = folioEl.querySelector('[data-demo-layer="aura"]');
    const pillRace = folioEl.querySelector('[data-demo-pill="race"]');
    const pillWeapon = folioEl.querySelector('[data-demo-pill="weapon"]');
    const pillPower = folioEl.querySelector('[data-demo-pill="power"]');
    const synergiesEl = folioEl.querySelector('[data-demo-synergies]');
    const counterEl = folioEl.querySelector('[data-demo-count]');

    const stepRace = document.querySelector('[data-demo-step="race"]');
    const stepWeapon = document.querySelector('[data-demo-step="weapon"]');
    const stepPower = document.querySelector('[data-demo-step="power"]');

    const icons = data.icons || { races: {}, weapons: {}, powers: {} };
    const pigments = data.pigments || {};
    const powerSigils = data.powerSigils || {};
    const raritiesList = Object.values(data.rarities || {});

    const resolveIcon = (category, id) => (icons[category] && icons[category][id]) || { type: 'svg', viewBox: '0 0 48 48', markup: '' };

    const renderInlineIconHtml = (category, id, label) => {
        const icon = resolveIcon(category, id);
        if (icon.type === 'image' && icon.url) {
            return `<img class="trait-pill-icon codex-icon--custom" src="${escapeHtml(icon.url)}" alt="${escapeHtml(label)}">`;
        }
        return `<svg class="trait-pill-icon" viewBox="${escapeHtml(icon.viewBox || '0 0 48 48')}" aria-hidden="true">${icon.markup || ''}</svg>`;
    };

    const renderSectorIcon = (category, id, x, y, midDeg, size, iconColor) => {
        const icon = resolveIcon(category, id);
        const half = (size / 2).toFixed(2);
        if (icon.type === 'image' && icon.url) {
            const bgRadius = (size * 0.62).toFixed(2);
            const clipAttr = [25, 30, 34].includes(size) ? ` clip-path="url(#welcome-clip-${size})"` : '';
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
    };

    const drawRing = (el, category, segments, rInner, rOuter, options) => {
        const cx = 250;
        const cy = 250;
        let markup = '';

        segments.forEach((seg, idx) => {
            const startDeg = Number(seg.start || 0);
            const endDeg = Number(seg.end || 0);
            const midDeg = startDeg + (endDeg - startDeg) / 2;
            const path = annularSectorPath(cx, cy, rInner, rOuter, startDeg, endDeg);
            const fill = options.fillFor(seg, idx);
            const iconColor = options.iconFor(seg, idx);
            const pos = polarToCartesian(cx, cy, (rInner + rOuter) / 2, midDeg);

            markup += `<g><title>${escapeHtml(seg.name || seg.id)}</title>`;
            markup += `<path d="${path}" fill="${fill}" stroke="#4A3618" stroke-width="1.15"/>`;
            markup += renderSectorIcon(category, seg.id, pos.x, pos.y, midDeg, options.iconSize, iconColor);
            markup += '</g>';
        });

        el.innerHTML = markup;
    };

    const raceSegments = data.wheels?.race?.segments || [];
    const weaponSegments = data.wheels?.weapon?.segments || [];
    const powerSegments = data.wheels?.power?.segments || [];

    drawRing(ringPower, 'powers', powerSegments, 184, 242, {
        fillFor: (seg) => seg.color || pigments[seg.id]?.pigment_hex || '#6B4A2A',
        iconFor: () => '#FBF2DC',
        iconSize: 25,
    });
    drawRing(ringWeapon, 'weapons', weaponSegments, 126, 184, {
        fillFor: (seg, idx) => seg.color || (idx % 2 === 0 ? '#F3E8D0' : '#E0D0AE'),
        iconFor: () => '#2A1D11',
        iconSize: 34,
    });
    drawRing(ringRace, 'races', raceSegments, 66, 126, {
        fillFor: (seg, idx) => seg.color || (idx % 2 === 0 ? '#E9DBBE' : '#D9C8A2'),
        iconFor: () => '#2A1D11',
        iconSize: 30,
    });

    const rotations = {
        race: Number(data.preset?.rotations?.race || 0),
        weapon: Number(data.preset?.rotations?.weapon || 0),
        power: Number(data.preset?.rotations?.power || 0),
    };

    const applyInstantRotation = (el, deg) => {
        el.style.transitionDuration = '0ms';
        el.style.transform = `rotate(${deg}deg)`;
    };

    const applySpin = (el, deg, durationMs) => {
        if (el.style.transitionDuration === '0ms') {
            void el.getBoundingClientRect();
        }
        el.style.transitionDuration = `${durationMs}ms`;
        el.style.transitionTimingFunction = 'cubic-bezier(0.14, 0.85, 0.22, 1)';
        el.style.transform = `rotate(${deg}deg)`;
    };

    applyInstantRotation(ringRace, rotations.race);
    applyInstantRotation(ringWeapon, rotations.weapon);
    applyInstantRotation(ringPower, rotations.power);

    const detectSynergies = (raceId, weaponId, powerId) => {
        return (data.synergies || []).filter((syn) => {
            const req = syn.requires || {};
            if (Array.isArray(req.race) && !req.race.includes(raceId)) return false;
            if (Array.isArray(req.weapon) && !req.weapon.includes(weaponId)) return false;
            if (Array.isArray(req.power) && !req.power.includes(powerId)) return false;
            return true;
        });
    };

    const computeTargetAngle = (currentDeg, segment, extraTurns) => {
        const width = Number(segment.end) - Number(segment.start);
        const jitter = (Math.random() - 0.5) * 0.56 * width;
        const landing = ((360 - Number(segment.center) + jitter) % 360 + 360) % 360;
        const currentMod = ((currentDeg % 360) + 360) % 360;
        const forward = ((landing - currentMod) % 360 + 360) % 360;
        return Number((currentDeg + extraTurns * 360 + forward).toFixed(2));
    };

    const setStepState = (stepEl, value, state, accent = null) => {
        if (!stepEl) return;
        stepEl.classList.toggle('is-active', state === 'active');
        stepEl.classList.toggle('is-locked', state === 'locked');
        if (accent) {
            stepEl.style.setProperty('--step-accent', accent);
        } else {
            stepEl.style.removeProperty('--step-accent');
        }
        const valEl = stepEl.querySelector('[data-demo-step-val]');
        if (valEl) valEl.textContent = value;
    };

    const setPill = (pillEl, category, id, label, accent = null) => {
        if (!pillEl) return;
        pillEl.classList.remove('is-pending');
        if (accent) {
            pillEl.style.setProperty('--power-hex', accent);
        } else {
            pillEl.style.removeProperty('--power-hex');
        }
        pillEl.innerHTML = `${renderInlineIconHtml(category, id, label)}<span>${escapeHtml(label)}</span>`;
        pillEl.setAttribute('title', label);
    };

    const setPillPending = (pillEl, label) => {
        if (!pillEl) return;
        pillEl.classList.add('is-pending');
        pillEl.style.removeProperty('--power-hex');
        pillEl.innerHTML = `<span>${escapeHtml(label)}</span>`;
        pillEl.setAttribute('title', label);
    };

    const renderSynergies = (list) => {
        if (!synergiesEl) return;
        if (!list || list.length === 0) {
            synergiesEl.innerHTML = '<p class="welcome-demo-syn-desc italic">Aucune synergie sur ce tirage — relancez la Volvelle pour révéler l\'une des 16 alliances secrètes.</p>';
            return;
        }

        const badges = list.map((syn) => {
            const cls = syn.is_unstable ? 'welcome-demo-syn-badge is-unstable' : 'welcome-demo-syn-badge';
            const glyph = syn.is_unstable ? 'ϟ' : '✦';
            return `<span class="${cls}"><span aria-hidden="true">${glyph}</span><span>${escapeHtml(syn.name)}</span></span>`;
        }).join('');

        const desc = list.map((syn) => escapeHtml(syn.description)).join(' · ');
        synergiesEl.innerHTML = `<div class="welcome-demo-syn-list">${badges}</div><p class="welcome-demo-syn-desc">${desc}</p>`;
    };

    const setRarityBadge = (rarity) => {
        if (!rarityEl || !rarity) return;
        folioEl.setAttribute('data-rarity', rarity.key);
        rarityEl.style.setProperty('--seal-hex', rarity.seal_hex);
        rarityEl.innerHTML = `<span class="rarity-wax-dot" aria-hidden="true"></span><span>${escapeHtml(rarity.label)}</span>`;
    };

    const setPowerSigil = (powerId, hex) => {
        if (!sigilEl) return;
        const paths = powerSigils[powerId] || powerSigils.invisibility || '';
        sigilEl.innerHTML = `<svg class="codex-sigil-watermark" viewBox="0 0 120 120" style="color: ${escapeHtml(hex)};" aria-hidden="true">${paths}</svg>`;
    };

    let spinning = false;
    let spinCount = 0;
    let timers = [];
    let tickStops = [];

    const clearRun = () => {
        timers.forEach((id) => window.clearTimeout(id));
        timers = [];
        tickStops.forEach((stop) => stop());
        tickStops = [];
    };

    const finishRollDisplay = (race, weapon, power, rarity, matchedSynergies) => {
        const pigment = pigments[power.id] || { pigment_hex: '#6B4A2A', pigment_soft: 'rgba(107, 74, 42, 0.16)' };
        const raceUrl = data.assets?.races?.[race.id] || '';
        const weaponUrl = data.assets?.weapons?.[weapon.id] || '';
        const auraUrl = data.assets?.auras?.[weapon.id]?.[power.id] || '';
        const isInvis = power.id === 'invisibility';
        const isPale = power.id === 'ice' || power.id === 'lightning';
        const isTeleport = power.id === 'teleportation';

        if (dollEl) {
            dollEl.classList.toggle('is-contrast-halo', isPale);
            dollEl.style.setProperty('--halo-pigment', pigment.pigment_soft);
        }

        if (layerRace && raceUrl) {
            layerRace.src = raceUrl;
            layerRace.alt = race.name;
            layerRace.classList.remove('is-hidden-layer');
        }
        if (layerWeapon) {
            if (!(isInvis && auraUrl) && weaponUrl) {
                layerWeapon.src = weaponUrl;
                layerWeapon.alt = weapon.name;
                layerWeapon.classList.remove('is-hidden-layer');
            } else {
                layerWeapon.classList.add('is-hidden-layer');
            }
        }
        if (layerAura) {
            if (auraUrl) {
                layerAura.src = auraUrl;
                layerAura.alt = `Aura ${power.name}`;
                layerAura.classList.toggle('is-pale-aura', isPale);
                layerAura.classList.toggle('is-teleport-aura', isTeleport);
                layerAura.classList.remove('is-hidden-layer');
            } else {
                layerAura.classList.add('is-hidden-layer');
            }
        }

        setPowerSigil(power.id, pigment.pigment_hex);
        setPill(pillRace, 'races', race.id, race.name);
        setPill(pillWeapon, 'weapons', weapon.id, weapon.name);
        setPill(pillPower, 'powers', power.id, power.name, pigment.pigment_hex);
        setStepState(stepRace, race.name, 'locked');
        setStepState(stepWeapon, weapon.name, 'locked');
        setStepState(stepPower, power.name, 'locked', pigment.pigment_hex);
        setRarityBadge(rarity);
        renderSynergies(matchedSynergies);

        if (statusEl) {
            statusEl.textContent = matchedSynergies.length >= 2
                ? 'Double Synergie révélée !'
                : (rarity.key === 'legendary' ? 'Folio Légendaire scellé !' : 'Combattant assemblé');
        }

        spinCount += 1;
        if (counterEl) {
            counterEl.textContent = `Essai #${spinCount} · Tirage libre (non sauvegardé)`;
        }

        audio.play(`reveal-${rarity.key}`);

        if (rarity.key === 'legendary') {
            burstGoldenConfetti(68);
        } else if (matchedSynergies.length >= 2) {
            burstGoldenConfetti(44);
        }
    };

    spinBtn.addEventListener('click', () => {
        if (spinning) return;
        spinning = true;
        spinBtn.disabled = true;
        clearRun();

        const race = weightedPick(raceSegments);
        const weapon = weightedPick(weaponSegments);
        const power = weightedPick(powerSegments);
        const rarity = weightedPick(raritiesList);
        const matchedSynergies = detectSynergies(race.id, weapon.id, power.id);
        const pigment = pigments[power.id] || { pigment_hex: '#6B4A2A', pigment_soft: 'rgba(107, 74, 42, 0.16)' };

        const raceUrl = data.assets?.races?.[race.id] || '';
        const weaponUrl = data.assets?.weapons?.[weapon.id] || '';
        const auraUrl = data.assets?.auras?.[weapon.id]?.[power.id] || '';
        [raceUrl, weaponUrl, auraUrl].forEach((url) => {
            if (!url) return;
            const img = new Image();
            img.decoding = 'async';
            img.src = url;
        });

        rotations.race = computeTargetAngle(rotations.race, race, 3);
        rotations.weapon = computeTargetAngle(rotations.weapon, weapon, 4);
        rotations.power = computeTargetAngle(rotations.power, power, 5);

        if (prefersReducedMotion()) {
            applyInstantRotation(ringRace, rotations.race);
            applyInstantRotation(ringWeapon, rotations.weapon);
            applyInstantRotation(ringPower, rotations.power);
            finishRollDisplay(race, weapon, power, rarity, matchedSynergies);
            spinning = false;
            spinBtn.disabled = false;
            return;
        }

        const durRace = 1100;
        const durWeapon = 1900;
        const durPower = 2700;

        folioEl.setAttribute('data-rarity', 'pending');
        if (statusEl) statusEl.textContent = 'Les 3 anneaux tournent...';
        if (rarityEl) {
            rarityEl.style.setProperty('--seal-hex', '#6B4A2A');
            rarityEl.innerHTML = '<span class="rarity-wax-dot" aria-hidden="true"></span><span>Scellement...</span>';
        }
        if (synergiesEl) {
            synergiesEl.innerHTML = '<p class="welcome-demo-syn-desc italic">Lecture des sceaux en cours...</p>';
        }

        layerRace?.classList.add('is-hidden-layer');
        layerWeapon?.classList.add('is-hidden-layer');
        layerAura?.classList.add('is-hidden-layer');

        setStepState(stepRace, '...', 'active');
        setStepState(stepWeapon, '...', 'active');
        setStepState(stepPower, '...', 'active');
        setPillPending(pillRace, 'Race...');
        setPillPending(pillWeapon, 'Arme...');
        setPillPending(pillPower, 'Pouvoir...');

        glowRace?.classList.add('is-active-ring');
        glowWeapon?.classList.add('is-active-ring');
        glowPower?.classList.add('is-active-ring');

        applySpin(ringRace, rotations.race, durRace);
        applySpin(ringWeapon, rotations.weapon, durWeapon);
        applySpin(ringPower, rotations.power, durPower);

        tickStops.push(trackRingTicks(ringRace, raceSegments, durRace, () => audio.play('wheel-tick')));
        tickStops.push(trackRingTicks(ringWeapon, weaponSegments, durWeapon, () => audio.play('wheel-tick')));
        tickStops.push(trackRingTicks(ringPower, powerSegments, durPower, () => audio.play('wheel-tick')));

        timers.push(window.setTimeout(() => {
            glowRace?.classList.remove('is-active-ring');
            setStepState(stepRace, race.name, 'locked');
            setPill(pillRace, 'races', race.id, race.name);
            if (layerRace && raceUrl) {
                layerRace.src = raceUrl;
                layerRace.alt = race.name;
                layerRace.classList.remove('is-hidden-layer');
            }
            if (statusEl) statusEl.textContent = `Race scellée : ${race.name}`;
            audio.play('ring-lock');
        }, durRace));

        timers.push(window.setTimeout(() => {
            glowWeapon?.classList.remove('is-active-ring');
            setStepState(stepWeapon, weapon.name, 'locked');
            setPill(pillWeapon, 'weapons', weapon.id, weapon.name);
            if (layerWeapon && weaponUrl) {
                layerWeapon.src = weaponUrl;
                layerWeapon.alt = weapon.name;
                layerWeapon.classList.remove('is-hidden-layer');
            }
            if (statusEl) statusEl.textContent = `Arme forgée : ${weapon.name}`;
            audio.play('ring-lock', { rate: 0.93 });
        }, durWeapon));

        timers.push(window.setTimeout(() => {
            glowPower?.classList.remove('is-active-ring');
            audio.play('ring-lock', { rate: 0.85 });
            finishRollDisplay(race, weapon, power, rarity, matchedSynergies);
            spinning = false;
            spinBtn.disabled = false;
        }, durPower));
    });
};

let welcomeInitialized = false;

export const initWelcomePage = () => {
    if (welcomeInitialized) return;
    if (!document.querySelector('[data-welcome-root]')) return;
    welcomeInitialized = true;

    initAudioToggle();
    initScrollReveal();
    initCardMicroTilt();
    initMiniVolvelle();
};
