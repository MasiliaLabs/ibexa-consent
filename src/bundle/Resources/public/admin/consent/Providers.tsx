import React from 'react';
import type { ReactNode } from 'react';

import { iconPath } from '@masilia-admin-kit/icons';
import { AssetsProvider, TranslatorProvider } from '@masilia-admin-kit/ids';
import { t } from './messages';

/** What the components of the design system need around them (their texts and the icons of the admin), and the class the page's styles hang on. */
export function Providers({ children }: { children: ReactNode }): React.ReactElement {
    return (
        <TranslatorProvider value={{ trans: (id) => t(id) }}>
            <AssetsProvider value={{ getIconPath: iconPath }}>
                <div className="masilia-consent-react">{children}</div>
            </AssetsProvider>
        </TranslatorProvider>
    );
}
