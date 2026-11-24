import { consentModeFor, cookieNames, cookiesToRemove, DENIED_BY_DEFAULT } from './core.mjs';

// What a choice does to the page: held scripts and frames are released, Google's consent mode is told, refused cookies are removed.

export function usesGoogle(config) {
    return config.services.some((service) => service.id === 'ga4' || service.id === 'gtm');
}

function gtag() {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(arguments);
}

/** Before any script of Google runs: everything denied until the visitor decides. */
export function setConsentModeDefault(config) {
    if (usesGoogle(config)) gtag('consent', 'default', { ...DENIED_BY_DEFAULT, wait_for_update: 500 });
}

export function updateConsentMode(config, choices) {
    if (usesGoogle(config)) gtag('consent', 'update', consentModeFor(choices));
}

/** Releases the scripts and frames of the accepted categories, once each, without reloading the page. */
export function activate(choices) {
    document.querySelectorAll('script[type="text/plain"][data-consent-category]').forEach((held) => {
        if (choices[held.dataset.consentCategory] !== true || held.dataset.consentActive) return;
        held.dataset.consentActive = '1';
        if (held.text.trim() !== '') {
            const inline = document.createElement('script');
            inline.text = held.text;
            held.after(inline);
        }
        if (held.dataset.src) {
            const external = document.createElement('script');
            external.src = held.dataset.src;
            external.async = held.hasAttribute('data-async');
            held.after(external);
        }
    });
    document.querySelectorAll('iframe[data-consent-category][data-consent-src]').forEach((frame) => {
        if (choices[frame.dataset.consentCategory] !== true) return;
        frame.src = frame.dataset.consentSrc;
        frame.removeAttribute('data-consent-src');
        const hold = frame.previousElementSibling;
        if (hold && hold.matches('.masilia-consent-hold')) hold.remove();
    });
}

/** A button before each held frame that opens the panel ("accept to see"). */
export function holdFrames(label) {
    document.querySelectorAll('iframe[data-consent-category][data-consent-src]').forEach((frame) => {
        const before = frame.previousElementSibling;
        if (before && before.matches('.masilia-consent-hold')) return;
        const hold = document.createElement('button');
        hold.type = 'button';
        hold.className = 'masilia-consent-hold';
        hold.textContent = label;
        hold.setAttribute('data-masilia-consent-open', '');
        frame.before(hold);
    });
}

function expire(name, config) {
    const host = location.hostname;
    const domains = new Set(['', host, '.' + host]);
    if (config.cookieDomain) domains.add(config.cookieDomain.startsWith('.') ? config.cookieDomain : '.' + config.cookieDomain);
    const parts = host.split('.');
    for (let i = 1; i < parts.length - 1; i++) domains.add('.' + parts.slice(i).join('.'));
    for (const domain of domains) {
        document.cookie = `${name}=; Max-Age=0; Path=/${domain ? `; Domain=${domain}` : ''}`;
    }
}

/** The cookies of the services whose category is not accepted. */
export function removeRefusedCookies(config, choices) {
    cookiesToRemove(cookieNames(document.cookie), config.services, choices).forEach((name) => expire(name, config));
}
