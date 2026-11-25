import { createRoot } from 'react-dom/client';

import { ConsentRoot } from './components/ConsentRoot';
import { consentStore } from './services/store';
import type { MountOptions } from './types/consent.types';

let instance: { root: ReturnType<typeof createRoot>; host: HTMLElement; created: boolean } | null = null;

/**
 * Starts the cookie consent. The address of the configuration is the data-api of the script tag that loaded the app (or `options.api`);
 * the app makes its own element at the end of <body> unless it is given one.
 *
 * @returns what takes the app away again
 */
export function mount(options: MountOptions = {}): () => void {
    if (instance !== null) {
        unmount();
    }
    const script = options.script ?? (document.currentScript as HTMLScriptElement | null);
    const api = options.api ?? script?.dataset.api;
    let host = options.element;
    const created = host === undefined;
    if (host === undefined) {
        host = document.createElement('div');
        document.body.appendChild(host);
    }
    host.classList.add('masilia-consent');

    const root = createRoot(host);
    root.render(<ConsentRoot api={api} config={options.config} host={host} />);
    instance = { root, host, created };

    return unmount;
}

export function unmount(): void {
    if (instance === null) {
        return;
    }
    instance.root.unmount();
    consentStore.clear();
    if (instance.created) {
        instance.host.remove();
    }
    instance = null;
}
