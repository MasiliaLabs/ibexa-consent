import { useEffect } from 'react';

import { useConsent } from '../hooks/useConsent';
import { useConsentConfig } from '../hooks/useConsentConfig';
import { allChoices } from '../state/choices';
import { readableOn } from '../state/color';
import { safeAccent } from '../state/tabs';
import type { ConsentConfig } from '../types/consent.types';
import { ConsentBanner } from './ConsentBanner';
import { PreferencesModal } from './PreferencesModal';
import { ReopenButton } from './ReopenButton';

interface ConsentRootProps {
    api?: string;
    config?: ConsentConfig;
    /** The element the app is mounted on: it carries the theme and the accent colour of the policy */
    host: HTMLElement;
}

/** Waits for the configuration; with none (not published, not found) nothing is drawn and the held scripts stay held. */
export function ConsentRoot({ api, config: given, host }: ConsentRootProps) {
    const config = useConsentConfig(api, given);

    return config === null ? null : <Consent config={config} host={host} />;
}

/** The banner while the visitor has not decided for this version of the policy, and the panel when asked for. */
function Consent({ config, host }: { config: ConsentConfig; host: HTMLElement }) {
    const { choices, panelOpen, openPanel, closePanel, save } = useConsent(config);

    useEffect(() => {
        host.dataset.theme = config.style.theme || 'light';
        const accent = safeAccent(config.style.accent);
        if (accent !== null) {
            host.style.setProperty('--mc-accent', accent);
            host.style.setProperty('--mc-accent-fg', readableOn(accent));
        }
    }, [config, host]);

    return (
        <div className="masilia-consent-scope" lang={config.language} dir={config.dir}>
            {choices === null ? (
                <ConsentBanner
                    texts={config.texts}
                    position={config.style.position || 'bottom'}
                    layout={config.style.layout || 'card'}
                    emphasis={config.style.emphasis || 'equal'}
                    onAccept={() => save(allChoices(config.categories, true))}
                    onReject={() => save(allChoices(config.categories, false))}
                    onCustomize={openPanel}
                />
            ) : null}
            {choices !== null && !panelOpen && config.preview !== true && config.style.reopen !== 'none' ? <ReopenButton label={config.texts.manage || 'Cookies'} onClick={openPanel} /> : null}
            {panelOpen ? <PreferencesModal config={config} choices={choices} onClose={closePanel} onSave={save} /> : null}
        </div>
    );
}
