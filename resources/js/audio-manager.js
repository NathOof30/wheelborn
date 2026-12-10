/**
 * T5.2 : effets sonores discrets (Web Audio API) et retour haptique.
 *
 * - Muet par défaut : le joueur active le son depuis la barre de navigation, le choix est gardé dans le localStorage.
 * - Chaque fichier n'est téléchargé et décodé qu'une fois, puis rejoué depuis la mémoire.
 * - Au plus MAX_VOICES sons en même temps, et un même son ne se relance pas avant `gap` ms (pas de mitraillette).
 * - Un fichier absent ou illisible est simplement ignoré : le jeu reste jouable sans aucun son.
 *
 * Les sons viennent des packs Kenney (CC0), voir public/audio/sfx/CREDITS.md.
 * N'importe quel code peut jouer un son avec `window.dispatchEvent(new CustomEvent('sfx', { detail: { sound: 'coin-drop' } }))`,
 * et un composant Livewire avec `$this->dispatch('sfx', sound: 'coin-drop')`.
 */

const STORAGE_KEY = 'wheelborn.sfx';
/** Volume général : les sons Kenney sont enregistrés à pleine puissance, on les joue nettement en dessous. */
const MASTER_VOLUME = 0.12;
const MAX_VOICES = 4;
const FORMATS = ['ogg'];

/**
 * files : variantes tirées au hasard (évite la répétition). Sans extension, le fichier est cherché en OGG ;
 * les sons de combat, synthétisés pour le jeu, sont des WAV et portent leur extension.
 * volume : relatif au volume général,
 * gap : délai minimal entre deux lectures, detune : variation aléatoire de hauteur (± fraction de vitesse).
 */
const SOUNDS = {
    'wheel-tick': { files: ['wheel-tick'], volume: 0.35, gap: 45 },
    'ring-lock': { files: ['ring-lock'], volume: 0.8, gap: 120 },
    'reveal-common': { files: ['reveal-common'], volume: 0.7 },
    'reveal-rare': { files: ['reveal-rare'], volume: 0.75 },
    'reveal-epic': { files: ['reveal-epic'], volume: 0.8 },
    'reveal-legendary': { files: ['reveal-legendary'], volume: 0.9 },
    'sword-hit': { files: ['sword-hit-1.wav', 'sword-hit-2.wav', 'sword-hit-3.wav'], volume: 0.7, gap: 60, detune: 0.06 },
    'sword-crit': { files: ['sword-crit.wav'], volume: 0.85, gap: 60, detune: 0.04 },
    dodge: { files: ['dodge.wav'], volume: 0.6, gap: 60, detune: 0.08 },
    ko: { files: ['ko.wav'], volume: 0.85 },
    'coin-drop': { files: ['coin-drop-1', 'coin-drop-2'], volume: 0.8, gap: 80, detune: 0.05 },
    'ui-toggle': { files: ['ui-toggle'], volume: 0.6 },
};

/** Vibrations courtes (Android ; iOS les ignore). Coupées en même temps que le son. */
const HAPTICS = {
    'sword-crit': 35,
    ko: [40, 60, 80],
    'reveal-legendary': [30, 50, 30, 50, 90],
};

class AudioManager {
    constructor() {
        this.enabled = this.readPreference();
        this.context = null;
        this.master = null;
        this.buffers = new Map();
        this.voices = [];
        this.lastPlayed = {};
        this.listeners = new Set();
        this.baseUrl = (document.querySelector('meta[name="sfx-base"]')?.content || '/audio/sfx').replace(/\/$/, '');
    }

    /** Branche les écouteurs globaux. Le contexte audio n'est créé qu'au premier geste du joueur (règle des navigateurs). */
    init() {
        const unlock = () => {
            if (this.enabled) {
                this.ensureContext();
            }
        };
        window.addEventListener('pointerdown', unlock, { passive: true });
        window.addEventListener('keydown', unlock);

        window.addEventListener('sfx', (event) => {
            const detail = Array.isArray(event.detail) ? (event.detail[0] || {}) : (event.detail || {});
            const sound = typeof detail === 'string' ? detail : detail.sound;
            if (sound) {
                this.play(sound);
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (!this.context) return;
            if (document.hidden) {
                this.context.suspend();
            } else if (this.enabled) {
                this.context.resume();
            }
        });
    }

    readPreference() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) === 'on';
        } catch {
            return false;
        }
    }

    isEnabled() {
        return this.enabled;
    }

    setEnabled(enabled) {
        this.enabled = Boolean(enabled);
        try {
            window.localStorage.setItem(STORAGE_KEY, this.enabled ? 'on' : 'off');
        } catch {
            // Navigation privée stricte : le choix ne vaut que pour cette page
        }

        if (this.enabled) {
            this.ensureContext();
        } else {
            this.stopAll();
        }

        this.listeners.forEach((listener) => listener(this.enabled));
    }

    /** Prévient un composant (le bouton de la nav) quand le son est activé ou coupé. */
    onChange(listener) {
        this.listeners.add(listener);

        return () => this.listeners.delete(listener);
    }

    ensureContext() {
        if (!this.context) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return null;

            this.context = new AudioContextClass();
            this.master = this.context.createGain();
            this.master.gain.value = MASTER_VOLUME;
            this.master.connect(this.context.destination);
        }

        if (this.context.state === 'suspended' && !document.hidden) {
            this.context.resume();
        }

        return this.context;
    }

    preloadAll() {
        Object.values(SOUNDS).forEach(({ files }) => files.forEach((file) => this.load(file)));
    }

    /** Décode un fichier une seule fois. Résout null s'il est absent ou illisible. */
    load(file) {
        if (!this.buffers.has(file)) {
            this.buffers.set(file, this.decodeFirstReadable(file));
        }

        return this.buffers.get(file);
    }

    async decodeFirstReadable(file) {
        const urls = /\.\w+$/.test(file)
            ? [`${this.baseUrl}/${file}`]
            : FORMATS.map((format) => `${this.baseUrl}/${file}.${format}`);

        for (const url of urls) {
            try {
                const response = await fetch(url);
                if (!response.ok) continue;

                const data = await response.arrayBuffer();

                return await this.context.decodeAudioData(data);
            } catch {
                // Format non pris en charge par ce navigateur : on essaie le suivant
            }
        }

        return null;
    }

    play(name, { rate = 1 } = {}) {
        const sound = SOUNDS[name];
        if (!this.enabled || !sound) return;

        const now = performance.now();
        if (sound.gap && now - (this.lastPlayed[name] || 0) < sound.gap) return;
        this.lastPlayed[name] = now;

        this.vibrate(name);

        const context = this.ensureContext();
        if (!context) return;

        const file = sound.files[Math.floor(Math.random() * sound.files.length)];
        const detune = sound.detune ? 1 + (Math.random() * 2 - 1) * sound.detune : 1;

        this.load(file).then((buffer) => {
            if (!buffer || !this.enabled) return;
            this.start(buffer, sound.volume ?? 1, rate * detune);
        });
    }

    start(buffer, volume, rate) {
        if (this.voices.length >= MAX_VOICES) {
            this.voices.shift().stop();
        }

        const source = this.context.createBufferSource();
        const gain = this.context.createGain();
        source.buffer = buffer;
        source.playbackRate.value = rate;
        gain.gain.value = volume;
        source.connect(gain).connect(this.master);

        source.onended = () => {
            this.voices = this.voices.filter((voice) => voice !== source);
        };
        this.voices.push(source);
        source.start();
    }

    stopAll() {
        this.voices.forEach((voice) => {
            try {
                voice.stop();
            } catch {
                // Déjà terminé
            }
        });
        this.voices = [];
    }

    vibrate(name) {
        const pattern = HAPTICS[name];
        if (pattern && typeof navigator.vibrate === 'function') {
            navigator.vibrate(pattern);
        }
    }
}

export const audio = new AudioManager();

/** Composant Alpine du bouton son (activé / coupé) de la barre de navigation. */
export function sfxToggle() {
    return {
        enabled: audio.isEnabled(),
        unsubscribe: null,

        init() {
            this.unsubscribe = audio.onChange((enabled) => {
                this.enabled = enabled;
            });
        },

        destroy() {
            this.unsubscribe?.();
        },

        toggle() {
            audio.setEnabled(!this.enabled);
            audio.play('ui-toggle');
        },

        get label() {
            return this.enabled ? 'Couper les effets sonores' : 'Activer les effets sonores';
        },
    };
}
