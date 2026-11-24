import React from 'react';
import { createRoot } from 'react-dom/client';

import { ConsentApp } from './ConsentApp.jsx';

/**
 * The cookie consent of the site, started from the markup of masilia_consent() (Twig): the configuration, already in the language of
 * the siteaccess, is in #masilia-consent-config; the app is mounted on #masilia-consent-root, whose data-* attributes carry the style.
 */
function mount() {
    const root = document.getElementById('masilia-consent-root');
    const source = document.getElementById('masilia-consent-config');
    if (!root || !source) return;
    let config;
    try {
        config = JSON.parse(source.textContent);
    } catch (e) {
        return;
    }
    createRoot(root).render(<ConsentApp config={config} position={root.dataset.position || 'bottom'} layout={root.dataset.layout || 'card'} />);
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount);
else mount();
