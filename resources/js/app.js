import battleAnimation from './battle-animation';
import { audio, sfxToggle } from './audio-manager';
import { codexVolvelle, initCodexUi } from './codex-ui';
import { initWelcomePage } from './welcome-demo';

initCodexUi();
audio.init();
initWelcomePage();

document.addEventListener('alpine:init', () => {
    window.Alpine.data('battleAnimation', battleAnimation);
    window.Alpine.data('codexVolvelle', codexVolvelle);
    window.Alpine.data('sfxToggle', sfxToggle);
});
