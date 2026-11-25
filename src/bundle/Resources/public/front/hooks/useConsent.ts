import { useCallback, useEffect, useRef, useState } from 'react';

import { sendLog } from '../services/consentApi';
import { readChoices, readStored, writeChoices } from '../services/cookieStore';
import { activate, holdFrames, removeRefusedCookies, removeRefusedStorage, setConsentModeDefault, updateConsentMode } from '../services/pageGate';
import { consentStore } from '../services/store';
import { withdrawn } from '../state/choices';
import type { Choices, ConsentConfig } from '../types/consent.types';

export interface ConsentState {
    /** null while the visitor has not decided for this version of the policy */
    choices: Choices | null;
    panelOpen: boolean;
    openPanel: () => void;
    closePanel: () => void;
    save: (next: Choices) => void;
}

/** The consent of the visitor: read from the cookie, saved to it, and what each choice does to the page. */
export function useConsent(config: ConsentConfig): ConsentState {
    // An editor who previews the draft sees the banner as a new visitor does: nothing is read, stored, sent or reloaded.
    const preview = config.preview === true;
    const known = useRef<Choices | null>(preview ? null : (readStored(config)?.c ?? null));
    const [choices, setChoices] = useState<Choices | null>(() => (preview ? null : readChoices(config)));
    const [panelOpen, setPanelOpen] = useState(false);

    const save = useCallback((next: Choices): void => {
        if (preview) {
            setChoices(next);
            setPanelOpen(false);

            return;
        }
        const lost = withdrawn(known.current, next);
        known.current = next;
        setChoices(next);
        setPanelOpen(false);
        writeChoices(config, next);
        if (config.logUrl) {
            sendLog(config.logUrl, { siteaccess: config.siteaccess, version: config.version, choices: next });
        }
        updateConsentMode(config, next);
        consentStore.set(next);
        window.dispatchEvent(new CustomEvent('masilia:consent', { detail: { choices: next, version: config.version } }));
        if (lost.length > 0) {
            // A script that ran cannot be taken back: the cookies go, and the page starts again without it.
            removeRefusedCookies(config, next);
            removeRefusedStorage(config, next);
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
            consentStore.set(choices);
        }
        // once, when the page loads
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        consentStore.setOpener(openPanel);
        const onClick = (event: MouseEvent): void => {
            if ((event.target as Element | null)?.closest?.('[data-masilia-consent-open]')) {
                openPanel();
            }
        };
        document.addEventListener('click', onClick);

        return () => {
            document.removeEventListener('click', onClick);
            consentStore.setOpener(null);
        };
    }, [openPanel]);

    return { choices, panelOpen, openPanel, closePanel, save };
}
