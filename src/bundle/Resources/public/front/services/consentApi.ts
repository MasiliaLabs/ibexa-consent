import type { Choices, ConsentConfig } from '../types/consent.types';

// The two calls the banner makes to the backend. The state of the consent is never asked of the server: it is the cookie of the browser.

/** The configuration of the site, or null when there is none to show (not published, not found, network down): then nothing is shown. */
export async function fetchConfig(url: string): Promise<ConsentConfig | null> {
    try {
        const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });

        return response.ok ? ((await response.json()) as ConsentConfig) : null;
    } catch {
        return null;
    }
}

/** The proof of a choice, sent once it is made. It does not wait for an answer and does not block anything. */
export function sendLog(url: string, payload: { siteaccess: string; version: number; choices: Choices }): void {
    if (typeof navigator.sendBeacon === 'function') {
        navigator.sendBeacon(url, new Blob([JSON.stringify(payload)], { type: 'application/json' }));
    }
}
