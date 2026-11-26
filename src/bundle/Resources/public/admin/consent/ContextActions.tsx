import React, { useEffect, useId, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

import { IconSvg } from '@masilia-admin-kit/IconSvg';
import { Button } from '@masilia-admin-kit/ids';
import { languageLabel } from './doc';
import { t } from './messages';

/**
 * The places the page keeps in the context menu of the admin: the `<li class="ibexa-context-menu__item">` that `page.html.twig` draws in
 * the block `context_menu`, under `.ibexa-content-menu-wrapper`, as the pages of the admin do for their own actions.
 */
export const SLOTS = {
    preview: 'masilia-consent-context-preview',
    export: 'masilia-consent-context-export',
    import: 'masilia-consent-context-import',
    discard: 'masilia-consent-context-discard',
    save: 'masilia-consent-context-save',
    publish: 'masilia-consent-context-publish',
} as const;

/** Draws its children in a slot of the context menu; where the page has no such slot (a template that was overridden), they stay where they are. */
export function ContextSlot({ id, children }: { id: string; children: React.ReactNode }): React.ReactElement {
    const target = document.getElementById(id);

    return target === null ? <>{children}</> : createPortal(children, target);
}

/** Takes the file at an address (the browser keeps it, the page stays where it is): what a link with `download` does, for a button. */
export function downloadFile(url: string, filename: string): void {
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
}

interface Preview {
    language: string;
    url: string;
}

/**
 * The preview of the draft on the site, as the split button of the admin ("Save and close" with its chevron): the button opens the
 * preview of the language being edited, the chevron opens the list of all the languages of the site, each a link to the draft on the
 * site of that language (a new tab: the editor keeps what is on screen). With one language there is nothing to choose: one plain button.
 */
export function PreviewMenu({ previews, current }: { previews: Preview[]; current: string }): React.ReactElement | null {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);
    const menuId = useId();

    useEffect(() => {
        if (!open) {
            return undefined;
        }
        const outside = (event: MouseEvent): void => {
            if (root.current !== null && !root.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const escape = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setOpen(false);
                root.current?.querySelector<HTMLElement>('.ibexa-split-btn__toggle-btn')?.focus();
            }
        };
        document.addEventListener('mousedown', outside);
        document.addEventListener('keydown', escape);

        return () => {
            document.removeEventListener('mousedown', outside);
            document.removeEventListener('keydown', escape);
        };
    }, [open]);

    if (previews.length === 0) {
        return null;
    }
    if (previews.length === 1) {
        const [only] = previews;

        return <Button type="secondary" onClick={() => { window.open(only.url, '_blank', 'noopener,noreferrer'); }}>{t('action.preview', { language: only.language })}</Button>;
    }

    const main = previews.find((preview) => preview.language === current) ?? previews[0];
    const openPreview = (url: string): void => { window.open(url, '_blank', 'noopener,noreferrer'); };

    // The markup of the admin's split button (components/split_btn) and of its menu (components/multilevel_popup_menu): its own script runs once
    // at load, on the buttons that exist then, so this one is driven here.
    return (
        <div
            ref={root}
            className="ibexa-split-btn ibexa-split-btn--secondary masilia-consent-context-preview"
            onBlur={(event) => {
                // tabbing out of the buttons and the list closes it
                if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
                    setOpen(false);
                }
            }}
        >
            <button type="button" className="btn ibexa-btn ibexa-btn--secondary ibexa-split-btn__main-btn" onClick={() => openPreview(main.url)}>
                <span className="ibexa-btn__label">{t('action.preview', { language: main.language })}</span>
            </button>
            <div className="ibexa-split-btn__split" />
            <button
                type="button"
                className={`btn ibexa-btn ibexa-btn--secondary ibexa-btn--no-text ibexa-split-btn__toggle-btn${open ? ' ibexa-split-btn__toggle-btn--subitems-opened' : ''}`}
                aria-label={t('preview.choose')}
                aria-expanded={open}
                aria-controls={menuId}
                onClick={() => setOpen((value) => !value)}
            >
                <IconSvg name="arrow-chevron-down" className="ibexa-split-btn__toggler-icon" />
            </button>
            {open ? (
                <div id={menuId} role="group" aria-label={t('preview.choose')} className="ibexa-popup-menu ibexa-multilevel-popup-menu__branch masilia-consent-context-menu">
                    <div className="ibexa-popup-menu__groups ibexa-multilevel-popup-menu__groups">
                        <div className="ibexa-popup-menu__group ibexa-multilevel-popup-menu__group">
                            {previews.map((preview) => (
                                <div key={preview.language} className="ibexa-popup-menu__item ibexa-multilevel-popup-menu__item">
                                    <a
                                        className="ibexa-popup-menu__item-content ibexa-multilevel-popup-menu__item-content"
                                        href={preview.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        onClick={() => setOpen(false)}
                                    >
                                        <span className="ibexa-btn__label">{languageLabel(preview.language)}</span>
                                    </a>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
