import React from 'react';

import { ContextButton } from '@masilia-admin-kit/ContextMenu';
import { languageLabel } from '@masilia-admin-kit/language';
import { PopupMenuItem } from '@masilia-admin-kit/PopupMenu';
import { SplitButton } from '@masilia-admin-kit/SplitButton';
import { t } from './messages';

interface Preview {
    language: string;
    url: string;
}

const open = (url: string): void => { window.open(url, '_blank', 'noopener,noreferrer'); };

/**
 * The preview of the draft on the site: the button opens the preview of the language being edited, the chevron lists the languages of the
 * site and opens the one chosen (a new tab: the editor keeps what is on screen). With one language there is nothing to choose.
 */
export function PreviewMenu({ previews, current }: { previews: Preview[]; current: string }): React.ReactElement | null {
    if (previews.length === 0) {
        return null;
    }
    const main = previews.find((preview) => preview.language === current) ?? previews[0];
    const label = t('action.preview', { language: main.language });

    if (previews.length === 1) {
        return <ContextButton onClick={() => open(main.url)}>{label}</ContextButton>;
    }

    return (
        <SplitButton label={label} menuLabel={t('preview.choose')} onClick={() => open(main.url)}>
            {previews.map((preview) => <PopupMenuItem key={preview.language} href={preview.url} external>{languageLabel(preview.language)}</PopupMenuItem>)}
        </SplitButton>
    );
}
