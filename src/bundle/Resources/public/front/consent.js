import {
    allChoices, buildCookie, consentModeFor, cookieNames, cookiesToRemove, DENIED_BY_DEFAULT, initialChoices,
    isCurrent, parseCookie, readCookie, serializeCookie, withdrawn,
} from './core.mjs';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

function readConfig() {
    const node = document.getElementById('masilia-consent-config');
    if (!node) return null;
    try {
        return JSON.parse(node.textContent);
    } catch (e) {
        return null;
    }
}

function gtag() {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(arguments);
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

function activate(choices) {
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
        if (choices[frame.dataset.consentCategory] === true) {
            frame.src = frame.dataset.consentSrc;
            frame.removeAttribute('data-consent-src');
            frame.previousElementSibling?.matches('.mc-frame-hold') && frame.previousElementSibling.remove();
        }
    });
}

function holdFrames(config) {
    document.querySelectorAll('iframe[data-consent-category][data-consent-src]').forEach((frame) => {
        if (frame.previousElementSibling?.matches('.mc-frame-hold')) return;
        const hold = document.createElement('button');
        hold.type = 'button';
        hold.className = 'mc-frame-hold';
        hold.textContent = config.texts.manage || 'Cookies';
        hold.dataset.masiliaConsentOpen = '';
        frame.before(hold);
    });
}

function init() {
    const config = readConfig();
    if (!config) return;
    const banner = document.getElementById('masilia-consent-banner');
    const panel = document.getElementById('masilia-consent-panel');
    if (!banner || !panel) return;

    const usesGoogle = config.services.some((service) => service.id === 'ga4' || service.id === 'gtm');
    if (usesGoogle) gtag('consent', 'default', { ...DENIED_BY_DEFAULT, wait_for_update: 500 });

    let state = parseCookie(readCookie(document.cookie, config.cookieName));
    let choices = isCurrent(state, config.version) ? state.c : null;
    let opener = null;

    const show = (node, visible) => {
        node.hidden = !visible;
    };

    const save = (next) => {
        const previous = choices ?? (state ? state.c : {});
        const lost = withdrawn(previous, next);
        choices = next;
        state = { v: config.version, c: next };
        document.cookie = buildCookie(config.cookieName, serializeCookie(config.version, next), {
            days: config.retentionDays, domain: config.cookieDomain, secure: location.protocol === 'https:',
        });
        if (config.logUrl && navigator.sendBeacon) {
            navigator.sendBeacon(config.logUrl, new Blob([JSON.stringify({ siteaccess: config.siteaccess, version: config.version, choices: next })], { type: 'application/json' }));
        }
        if (usesGoogle) gtag('consent', 'update', consentModeFor(next));
        window.dispatchEvent(new CustomEvent('masilia:consent', { detail: { choices: next, version: config.version } }));
        show(banner, false);
        closePanel();
        if (lost.length > 0) {
            const gone = cookiesToRemove(cookieNames(document.cookie), config.services, next);
            gone.forEach((name) => expire(name, config));
            location.reload();

            return;
        }
        activate(next);
    };

    const syncPanel = () => {
        const current = choices ?? initialChoices(config.categories);
        panel.querySelectorAll('input[data-mc-category]').forEach((input) => {
            input.checked = current[input.dataset.mcCategory] === true;
        });
    };

    const openPanel = () => {
        opener = document.activeElement;
        syncPanel();
        show(panel, true);
        panel.querySelector(FOCUSABLE)?.focus();
    };

    function closePanel() {
        if (panel.hidden) return;
        show(panel, false);
        opener?.focus?.();
    }

    document.addEventListener('click', (event) => {
        const target = event.target.closest('[data-mc-action], [data-masilia-consent-open]');
        if (!target) return;
        if (target.matches('[data-masilia-consent-open]')) return openPanel();
        const action = target.dataset.mcAction;
        if (action === 'accept') save(allChoices(config.categories, true));
        else if (action === 'reject') save(allChoices(config.categories, false));
        else if (action === 'customize') openPanel();
        else if (action === 'close') closePanel();
        else if (action === 'save') {
            const next = allChoices(config.categories, false);
            panel.querySelectorAll('input[data-mc-category]').forEach((input) => {
                next[input.dataset.mcCategory] = input.checked;
            });
            save(next);
        }
    });

    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') return closePanel();
        if (event.key !== 'Tab') return;
        const items = [...panel.querySelectorAll(FOCUSABLE)];
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    window.masiliaConsent = {
        has: (category) => (choices ?? {})[category] === true,
        choices: () => ({ ...(choices ?? {}) }),
        open: openPanel,
    };

    holdFrames(config);
    if (choices) {
        if (usesGoogle) gtag('consent', 'update', consentModeFor(choices));
        activate(choices);
    } else {
        show(banner, true);
    }
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
