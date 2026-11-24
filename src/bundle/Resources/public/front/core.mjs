// The rules of the consent, without the DOM: what the cookie holds, which cookies to remove, what Google's consent mode is told.

export function parseCookie(value) {
    if (!value) return null;
    try {
        const data = JSON.parse(value);
        if (data && typeof data === 'object' && typeof data.v === 'number' && data.c && typeof data.c === 'object') return data;
    } catch (e) {
        // an unreadable cookie is a cookie that was never given
    }
    return null;
}

export function serializeCookie(version, choices, now = Date.now()) {
    return JSON.stringify({ v: version, c: choices, t: Math.floor(now / 1000) });
}

/** The visitor has decided for this version of the policy (a new version asks again). */
export function isCurrent(state, version) {
    return state !== null && state.v === version;
}

export function initialChoices(categories) {
    const choices = {};
    for (const category of categories) choices[category.id] = category.required === true || category.default === true;
    return choices;
}

export function allChoices(categories, value) {
    const choices = {};
    for (const category of categories) choices[category.id] = category.required === true ? true : value;
    return choices;
}

export function matchesPattern(name, pattern) {
    return pattern.endsWith('*') ? name.startsWith(pattern.slice(0, -1)) : name === pattern;
}

/** The cookies present that belong to a service whose category is not accepted. */
export function cookiesToRemove(names, services, choices) {
    const found = new Set();
    for (const service of services) {
        if (choices[service.category] === true) continue;
        for (const name of names) {
            if (service.cookies.some((pattern) => matchesPattern(name, pattern))) found.add(name);
        }
    }
    return [...found];
}

/** Categories that were accepted and are not any more. */
export function withdrawn(before, after) {
    return Object.keys(before || {}).filter((id) => before[id] === true && after[id] !== true);
}

export function readCookie(cookieString, name) {
    for (const part of cookieString.split(';')) {
        const index = part.indexOf('=');
        if (index > -1 && part.slice(0, index).trim() === name) {
            try {
                return decodeURIComponent(part.slice(index + 1).trim());
            } catch (e) {
                return null; // a badly encoded cookie is a cookie that was never given
            }
        }
    }
    return null;
}

export function cookieNames(cookieString) {
    return cookieString
        .split(';')
        .map((part) => part.split('=')[0].trim())
        .filter(Boolean);
}

export function buildCookie(name, value, { days, domain, secure }) {
    let cookie = `${name}=${encodeURIComponent(value)}; Max-Age=${Math.round(days * 86400)}; Path=/; SameSite=Lax`;
    if (domain) cookie += `; Domain=${domain}`;
    if (secure) cookie += '; Secure';
    return cookie;
}

/** Google consent mode v2 signals for the choices. */
export function consentModeFor(choices) {
    const flag = (id) => (choices[id] === true ? 'granted' : 'denied');

    return {
        analytics_storage: flag('analytics'),
        ad_storage: flag('marketing'),
        ad_user_data: flag('marketing'),
        ad_personalization: flag('marketing'),
        functionality_storage: flag('preferences'),
        personalization_storage: flag('preferences'),
        security_storage: 'granted',
    };
}

export const DENIED_BY_DEFAULT = consentModeFor({});
