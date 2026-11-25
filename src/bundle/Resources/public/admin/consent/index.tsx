import React, { StrictMode } from 'react';
import type { ReactNode } from 'react';

import { ConsentApp } from './ConsentApp';

const ROOT_ID = 'masilia-consent-root';

interface ReactDomClient {
    createRoot: (container: Element) => { render: (node: ReactNode) => void };
}

/** Ibexa loads the React DOM client API as the global `ReactDOMClient` (react-dom-load); see the icons page. */
function mount(): void {
    const client = (window as unknown as { ReactDOMClient?: ReactDomClient }).ReactDOMClient;
    const container = document.getElementById(ROOT_ID);
    if (client === undefined || container === null) {
        return;
    }

    client.createRoot(container).render(
        <StrictMode>
            <ConsentApp sitesUrl={container.dataset.api ?? '/api/masilia/consent/sites'} previewHead={document.getElementById('masilia-consent-preview-head')?.innerHTML ?? ''} />
        </StrictMode>,
    );
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}
