import React, { StrictMode } from 'react';
import type { ReactNode } from 'react';

import { ConsentApp } from './ConsentApp';
import { ConsentList } from './ConsentList';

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

    const sitesUrl = container.dataset.api ?? '/api/masilia/consent/sites';
    // The page is the list of the policies, or the editor of one site (the address of the page says which, and the shell carries it)
    const page = container.dataset.view === 'edit' && container.dataset.site !== undefined
        ? <ConsentApp sitesUrl={sitesUrl} siteId={container.dataset.site} listUrl={container.dataset.listUrl ?? '/'} previewHead={document.getElementById('masilia-consent-preview-head')?.innerHTML ?? ''} />
        : <ConsentList sitesUrl={sitesUrl} />;

    client.createRoot(container).render(<StrictMode>{page}</StrictMode>);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}
