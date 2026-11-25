import { buildCookie, isCurrent, parseCookie, readCookie, serializeCookie } from '../state/cookie';
import type { Choices, ConsentConfig, StoredConsent } from '../types/consent.types';

/** What the cookie of the browser holds, whatever the version of the policy it was given for. */
export function readStored(config: ConsentConfig): StoredConsent | null {
    return parseCookie(readCookie(document.cookie, config.cookieName));
}

/** The choices given for the current version of the policy, null when the visitor must be asked. */
export function readChoices(config: ConsentConfig): Choices | null {
    const stored = readStored(config);

    return isCurrent(stored, config.version) ? stored.c : null;
}

export function writeChoices(config: ConsentConfig, choices: Choices): void {
    document.cookie = buildCookie(config.cookieName, serializeCookie(config.version, choices), {
        days: config.retentionDays,
        domain: config.cookieDomain,
        secure: location.protocol === 'https:',
    });
}
