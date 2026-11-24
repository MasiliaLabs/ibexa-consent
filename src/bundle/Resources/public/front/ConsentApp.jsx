import React from 'react';

import { Banner } from './Banner.jsx';
import { allChoices } from './core.mjs';
import { PreferencesModal } from './PreferencesModal.jsx';
import { useConsent } from './useConsent.js';

/** The banner while the visitor has not decided for this version of the policy, and the panel when asked for. */
export function ConsentApp({ config, position, layout }) {
    const { choices, panelOpen, openPanel, closePanel, save } = useConsent(config);

    return (
        <div className="masilia-consent-scope" lang={config.language} dir={config.dir}>
            {choices === null ? (
                <Banner
                    texts={config.texts}
                    position={position}
                    layout={layout}
                    onAccept={() => save(allChoices(config.categories, true))}
                    onReject={() => save(allChoices(config.categories, false))}
                    onCustomize={openPanel}
                />
            ) : null}
            {panelOpen ? <PreferencesModal config={config} choices={choices} onClose={closePanel} onSave={save} /> : null}
        </div>
    );
}
