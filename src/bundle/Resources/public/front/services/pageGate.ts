import { cookieNames } from '../state/cookie';
import { consentModeFor, cookiesToRemove, DENIED_BY_DEFAULT, storageKeysToRemove } from '../state/matching';
import type { Choices, ConsentConfig } from '../types/consent.types';

// What a choice does to the page: held scripts and frames are released, Google's consent mode is told, refused cookies are removed.

export function usesGoogle(config: ConsentConfig): boolean {
    return config.services.some((service) => service.id === 'ga4' || service.id === 'gtm');
}

/** Google's tag reads `arguments` objects from the data layer: it cannot be given an array, so the call goes through a function. */
function gtag(...args: unknown[]): void {
    window.dataLayer = window.dataLayer || [];
    const layer = window.dataLayer;
    // eslint-disable-next-line prefer-rest-params
    (function (): void { layer.push(arguments); }).apply(undefined, args as []);
}

/** Before any script of Google runs: everything denied until the visitor decides. */
export function setConsentModeDefault(config: ConsentConfig): void {
    if (usesGoogle(config)) {
        gtag('consent', 'default', { ...DENIED_BY_DEFAULT, wait_for_update: 500 });
    }
}

export function updateConsentMode(config: ConsentConfig, choices: Choices): void {
    if (usesGoogle(config)) {
        gtag('consent', 'update', consentModeFor(choices));
    }
}

/** Releases the scripts and frames of the accepted categories, once each, without reloading the page. */
export function activate(choices: Choices): void {
    document.querySelectorAll<HTMLScriptElement>('script[type="text/plain"][data-consent-category]').forEach((held) => {
        if (choices[held.dataset.consentCategory ?? ''] !== true || held.dataset.consentActive) {
            return;
        }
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
    document.querySelectorAll<HTMLIFrameElement>('iframe[data-consent-category][data-consent-src]').forEach((frame) => {
        if (choices[frame.dataset.consentCategory ?? ''] !== true) {
            return;
        }
        frame.src = frame.dataset.consentSrc ?? '';
        frame.removeAttribute('data-consent-src');
        const hold = frame.previousElementSibling;
        if (hold?.matches('.masilia-consent-hold')) {
            hold.remove();
        }
    });
    // Anything else that loads something from outside: images, videos, sources, embeds (data-consent-src), stylesheets (data-consent-href)
    document.querySelectorAll<HTMLElement>('[data-consent-category][data-consent-src]:not(iframe):not(script)').forEach((element) => {
        if (choices[element.dataset.consentCategory ?? ''] !== true) {
            return;
        }
        element.setAttribute('src', element.dataset.consentSrc ?? '');
        element.removeAttribute('data-consent-src');
        if (element.tagName === 'SOURCE') {
            (element.parentElement as HTMLMediaElement | null)?.load?.();
        }
    });
    document.querySelectorAll<HTMLElement>('[data-consent-category][data-consent-href]').forEach((element) => {
        if (choices[element.dataset.consentCategory ?? ''] !== true) {
            return;
        }
        element.setAttribute('href', element.dataset.consentHref ?? '');
        element.removeAttribute('data-consent-href');
    });
    // A held block of markup: it goes into the page, its scripts are made again so that they run
    document.querySelectorAll<HTMLTemplateElement>('template[data-consent-category]').forEach((block) => {
        if (choices[block.dataset.consentCategory ?? ''] !== true) {
            return;
        }
        const content = block.content.cloneNode(true) as DocumentFragment;
        content.querySelectorAll('script').forEach((script) => {
            const again = document.createElement('script');
            for (const attribute of Array.from(script.attributes)) {
                again.setAttribute(attribute.name, attribute.value);
            }
            again.text = script.text;
            script.replaceWith(again);
        });
        block.replaceWith(content);
    });
}

/** A button before each held frame that opens the panel ("accept to see"). */
export function holdFrames(label: string): void {
    document.querySelectorAll<HTMLIFrameElement>('iframe[data-consent-category][data-consent-src]').forEach((frame) => {
        if (frame.previousElementSibling?.matches('.masilia-consent-hold')) {
            return;
        }
        const hold = document.createElement('button');
        hold.type = 'button';
        hold.className = 'masilia-consent-hold';
        hold.textContent = label;
        hold.setAttribute('data-masilia-consent-open', '');
        frame.before(hold);
    });
}

function expire(name: string, config: ConsentConfig): void {
    const host = location.hostname;
    const domains = new Set(['', host, '.' + host]);
    if (config.cookieDomain) {
        domains.add(config.cookieDomain.startsWith('.') ? config.cookieDomain : '.' + config.cookieDomain);
    }
    const parts = host.split('.');
    for (let i = 1; i < parts.length - 1; i++) {
        domains.add('.' + parts.slice(i).join('.'));
    }
    for (const domain of domains) {
        document.cookie = `${name}=; Max-Age=0; Path=/${domain ? `; Domain=${domain}` : ''}`;
    }
}

/** The cookies of the services whose category is not accepted. */
export function removeRefusedCookies(config: ConsentConfig, choices: Choices): void {
    cookiesToRemove(cookieNames(document.cookie), config.services, choices).forEach((name) => expire(name, config));
}

/** The keys of localStorage and sessionStorage of the services whose category is not accepted. */
export function removeRefusedStorage(config: ConsentConfig, choices: Choices): void {
    for (const storage of [window.localStorage, window.sessionStorage]) {
        try {
            storageKeysToRemove(Object.keys(storage), config.services, choices).forEach((key) => storage.removeItem(key));
        } catch {
            // storage can be blocked by the browser: there is nothing to remove then
        }
    }
}
