import { useCallback, useEffect, useRef, useState } from 'react';

import { activate, holdFrames, removeRefusedCookies, setConsentModeDefault, updateConsentMode } from './activate.js';
import { buildCookie, isCurrent, parseCookie, readCookie, serializeCookie, withdrawn } from './core.mjs';

/** The consent of the visitor: read from the cookie, saved to it, and what each choice does to the page. */
export function useConsent(config) {
    // An editor who previews the draft sees the banner as a new visitor does: nothing is read, stored, sent or reloaded.
    const preview = config.preview === true;
    const stored = useRef(null);
    const [choices, setChoices] = useState(() => {
        if (preview) return null;
        stored.current = parseCookie(readCookie(document.cookie, config.cookieName));

        return isCurrent(stored.current, config.version) ? stored.current.c : null;
    });
    const [panelOpen, setPanelOpen] = useState(false);
    const known = useRef(stored.current ? stored.current.c : {});

    const save = useCallback((next) => {
        if (preview) {
            setChoices(next);
            setPanelOpen(false);

            return;
        }
        const lost = withdrawn(known.current, next);
        known.current = next;
        setChoices(next);
        setPanelOpen(false);
        document.cookie = buildCookie(config.cookieName, serializeCookie(config.version, next), {
            days: config.retentionDays, domain: config.cookieDomain, secure: location.protocol === 'https:',
        });
        if (config.logUrl && navigator.sendBeacon) {
            navigator.sendBeacon(config.logUrl, new Blob([JSON.stringify({ siteaccess: config.siteaccess, version: config.version, choices: next })], { type: 'application/json' }));
        }
        updateConsentMode(config, next);
        window.dispatchEvent(new CustomEvent('masilia:consent', { detail: { choices: next, version: config.version } }));
        if (lost.length > 0) {
            // A script that ran cannot be taken back: the cookies go, and the page starts again without it.
            removeRefusedCookies(config, next);
            location.reload();

            return;
        }
        activate(next);
    }, [config, preview]);

    const openPanel = useCallback(() => setPanelOpen(true), []);
    const closePanel = useCallback(() => setPanelOpen(false), []);

    useEffect(() => {
        setConsentModeDefault(config);
        holdFrames(config.texts.manage || 'Cookies');
        if (choices) {
            updateConsentMode(config, choices);
            activate(choices);
        }
        // once, when the page loads
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const current = useRef(choices);
    current.current = choices;
    useEffect(() => {
        window.masiliaConsent = { has: (category) => (current.current ?? {})[category] === true, choices: () => ({ ...(current.current ?? {}) }), open: openPanel };
        const onClick = (event) => {
            if (event.target.closest && event.target.closest('[data-masilia-consent-open]')) openPanel();
        };
        document.addEventListener('click', onClick);

        return () => document.removeEventListener('click', onClick);
    }, [openPanel]);

    return { choices, panelOpen, openPanel, closePanel, save };
}
