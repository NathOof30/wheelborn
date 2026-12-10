import battleAnimation from './battle-animation';
import { audio, sfxToggle } from './audio-manager';
import { codexVolvelle, initCodexUi } from './codex-ui';

initCodexUi();
audio.init();

document.addEventListener('alpine:init', () => {
    window.Alpine.data('battleAnimation', battleAnimation);
    window.Alpine.data('codexVolvelle', codexVolvelle);
    window.Alpine.data('sfxToggle', sfxToggle);
});
