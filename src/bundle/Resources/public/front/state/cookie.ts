import type { Choices, StoredConsent } from '../types/consent.types';

// The consent cookie: what it holds, how it is written and read. No DOM here: the functions take and return strings.

export function parseCookie(value: string | null | undefined): StoredConsent | null {
    if (!value) {
        return null;
    }
    try {
        const data: unknown = JSON.parse(value);
        if (typeof data === 'object' && data !== null) {
            const candidate = data as Partial<StoredConsent>;
            if (typeof candidate.v === 'number' && typeof candidate.c === 'object' && candidate.c !== null) {
                return candidate as StoredConsent;
            }
        }
    } catch {
        // an unreadable cookie is a cookie that was never given
    }

    return null;
}

export function serializeCookie(version: number, choices: Choices, now: number = Date.now()): string {
    return JSON.stringify({ v: version, c: choices, t: Math.floor(now / 1000) });
}

/** The visitor has decided for this version of the policy (a new version asks again). */
export function isCurrent(state: StoredConsent | null, version: number): state is StoredConsent {
    return state !== null && state.v === version;
}

export function readCookie(cookieString: string, name: string): string | null {
    for (const part of cookieString.split(';')) {
        const index = part.indexOf('=');
        if (index > -1 && part.slice(0, index).trim() === name) {
            try {
                return decodeURIComponent(part.slice(index + 1).trim());
            } catch {
                return null; // a badly encoded cookie is a cookie that was never given
            }
        }
    }

    return null;
}

export function cookieNames(cookieString: string): string[] {
    return cookieString
        .split(';')
        .map((part) => part.split('=')[0].trim())
        .filter(Boolean);
}

export function buildCookie(name: string, value: string, options: { days: number; domain?: string | null; secure?: boolean }): string {
    let cookie = `${name}=${encodeURIComponent(value)}; Max-Age=${Math.round(options.days * 86400)}; Path=/; SameSite=Lax`;
    if (options.domain) {
        cookie += `; Domain=${options.domain}`;
    }
    if (options.secure) {
        cookie += '; Secure';
    }

    return cookie;
}
