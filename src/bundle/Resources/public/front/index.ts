import { consentStore } from './services/store';
import { mount, unmount } from './init';
import './styles/tokens.css';
import './styles/ConsentBanner.css';
import './styles/PreferencesModal.css';

export { mount, unmount };
export type { ConsentConfig, MasiliaConsentApi, MountOptions } from './types/consent.types';

// The app starts by itself when its script tag asks for it: <script src="…" defer data-masilia-consent data-api="/masilia/consent/config">
const script = document.currentScript as HTMLScriptElement | null;
window.MasiliaConsent = { mount };
// What the page asks of the banner exists as soon as the script runs, before the configuration is fetched.
window.masiliaConsent = {
    has: (category) => consentStore.get()?.[category] === true,
    choices: () => ({ ...(consentStore.get() ?? {}) }),
    open: () => consentStore.open(),
    onChange: (callback, options) => consentStore.onChange(callback, options),
};

if (script?.hasAttribute('data-masilia-consent')) {
    const start = (): void => {
        mount({ script });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}
