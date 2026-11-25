import { mount, unmount } from './init';
import './styles/tokens.css';
import './styles/ConsentBanner.css';
import './styles/PreferencesModal.css';

export { mount, unmount };
export type { ConsentConfig, MasiliaConsentApi, MountOptions } from './types/consent.types';

// The app starts by itself when its script tag asks for it: <script src="…" defer data-masilia-consent data-api="/masilia/consent/config">
const script = document.currentScript as HTMLScriptElement | null;
window.MasiliaConsent = { mount };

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
