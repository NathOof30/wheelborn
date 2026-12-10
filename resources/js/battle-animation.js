import { audio } from './audio-manager';
import { prefersReducedMotion } from './game-feel';

const STEP_DELAY_MS = 450;
const REDUCED_MOTION_DELAY_MS = 90;

// T5.3 : un coup est « lourd » s'il retire au moins 20 % des PV max de la cible
const HEAVY_HIT_RATIO = 0.2;
const SHAKE_DURATION_MS = { crit: 420, ko: 650 };
const FLASH_DURATION_MS = 520;

const ENTRY_STYLES = {
    crit: 'codex-log-entry codex-log-crit',
    dodge: 'codex-log-entry codex-log-dodge',
    counter: 'codex-log-entry codex-log-counter',
    initiative: 'codex-log-entry codex-log-initiative',
    end: 'codex-log-entry codex-log-end',
    burn: 'codex-log-entry codex-log-burn',
    burn_applied: 'codex-log-entry codex-log-burn',
    poison: 'codex-log-entry codex-log-poison',
    poison_applied: 'codex-log-entry codex-log-poison',
    freeze: 'codex-log-entry codex-log-freeze',
    stun: 'codex-log-entry codex-log-stun',
    skip: 'codex-log-entry codex-log-skip',
    regen: 'codex-log-entry codex-log-regen',
    lifesteal: 'codex-log-entry codex-log-lifesteal',
    shield: 'codex-log-entry codex-log-shield',
    absorb: 'codex-log-entry codex-log-absorb',
};

export default () => ({
    log: [],
    step: 0,
    done: false,
    timer: null,
    pendingStats: null,
    shakeClass: '',
    flashing: { challenger: false, opponent: false },
    maxHp: { challenger: 0, opponent: 0 },
    impactTimers: [],

    init() {
        this.$watch('step', () => this.$nextTick(() => {
            if (this.$refs.log) {
                this.$refs.log.scrollTop = this.$refs.log.scrollHeight;
            }
        }));
    },

    destroy() {
        clearInterval(this.timer);
        this.clearImpacts();
        this.pendingStats = null;
    },

    play({ log, stats, replay = false }) {
        this.reset();
        this.log = Array.isArray(log) ? log : [];
        this.pendingStats = stats;

        const reducedMotion = prefersReducedMotion();
        this.maxHp = this.maxHpFromLog(this.log);

        if (replay) {
            this.$root.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
        }

        const delay = reducedMotion ? REDUCED_MOTION_DELAY_MS : STEP_DELAY_MS;
        this.timer = setInterval(() => (this.step < this.log.length ? this.advance() : this.finish()), delay);
    },

    /** Affiche l'entrée suivante du journal et déclenche son retour visuel et sonore. */
    advance() {
        this.step++;
        const entry = this.log[this.step - 1];
        this.sound(entry);
        this.react(entry);
    },

    /** T5.2 : bruitage du coup (joué même si les animations sont réduites, le son a son propre bouton). */
    sound(entry) {
        if (!entry) return;

        if (entry.type === 'end' && entry.target && entry.hp?.[entry.target] <= 0) {
            audio.play('ko');
        } else if (entry.type === 'crit') {
            audio.play('sword-crit');
        } else if (entry.type === 'hit') {
            audio.play('sword-hit');
        } else if (entry.type === 'dodge') {
            audio.play('dodge');
        }
    },

    /**
     * T5.3 : secousse d'écran sur coup critique ou K.O., flash rouge sur la carte qui encaisse un coup lourd.
     * Rien ne bouge si l'utilisateur a demandé à réduire les animations.
     */
    react(entry) {
        if (!entry || prefersReducedMotion()) {
            return;
        }

        const isKo = entry.type === 'end' && entry.target && entry.hp?.[entry.target] <= 0;
        if (isKo) {
            this.shake('ko');
        } else if (entry.type === 'crit') {
            this.shake('crit');
        }

        const isDamage = entry.type === 'crit' || entry.type === 'hit';
        const targetMaxHp = this.maxHp[entry.target] || 0;
        if (isDamage && targetMaxHp > 0 && entry.value >= targetMaxHp * HEAVY_HIT_RATIO) {
            this.flash(entry.target);
        }
    },

    shake(kind) {
        // Retirer puis remettre la classe relance l'animation CSS même sur deux critiques d'affilée
        this.shakeClass = '';
        requestAnimationFrame(() => {
            this.shakeClass = `is-shaking-${kind}`;
            this.later(() => { this.shakeClass = ''; }, SHAKE_DURATION_MS[kind]);
        });
    },

    flash(side) {
        this.flashing[side] = false;
        requestAnimationFrame(() => {
            this.flashing[side] = true;
            this.later(() => { this.flashing[side] = false; }, FLASH_DURATION_MS);
        });
    },

    later(callback, delay) {
        this.impactTimers.push(setTimeout(callback, delay));
    },

    clearImpacts() {
        this.impactTimers.forEach(clearTimeout);
        this.impactTimers = [];
        this.shakeClass = '';
        this.flashing = { challenger: false, opponent: false };
    },

    /** PV max de chaque camp : le plus haut total de PV vu dans le journal (personne ne dépasse son maximum). */
    maxHpFromLog(log) {
        return log.reduce((max, entry) => ({
            challenger: Math.max(max.challenger, entry.hp?.challenger ?? 0),
            opponent: Math.max(max.opponent, entry.hp?.opponent ?? 0),
        }), { challenger: 0, opponent: 0 });
    },

    finish() {
        clearInterval(this.timer);
        this.step = this.log.length;
        this.done = true;
        this.revealStats();
    },

    reset() {
        clearInterval(this.timer);
        this.clearImpacts();
        this.revealStats();
        this.log = [];
        this.step = 0;
        this.done = false;
    },

    revealStats() {
        if (this.pendingStats) {
            this.$dispatch('stats-updated', this.pendingStats);
            this.pendingStats = null;
        }
    },

    get entries() {
        return this.log.slice(0, this.step);
    },

    hp(side, maxHp) {
        return this.step ? this.log[this.step - 1].hp[side] : maxHp;
    },

    pct(side, maxHp) {
        if (!maxHp) {
            return 0;
        }

        return Math.max(0, Math.min(100, (this.hp(side, maxHp) / maxHp) * 100));
    },

    style(entry) {
        return ENTRY_STYLES[entry.type] ?? 'codex-log-entry codex-log-attack';
    },
});
