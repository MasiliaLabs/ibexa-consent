import React, { useEffect, useMemo, useRef, useState } from 'react';
import type { MutableRefObject, ReactNode } from 'react';
import { createPortal } from 'react-dom';

import { isInert, slotTarget } from './frameEvents';

/** Where a text is, in the frame (pixels of the frame), and which one it is: "text:title", "category:analytics:name". */
export interface FrameClick {
    key: string;
    rect: { left: number; top: number; width: number; height: number };
}

export interface PreviewFrameHandle {
    /** Gives the focus back to a text of the preview (after its editor closes) */
    focusSlot: (key: string) => void;
}

interface PreviewFrameProps {
    /** The <link> tags of the stylesheet of the banner, as the server renders them */
    head: string;
    mobile: boolean;
    title: string;
    /** A text was asked for (click, Enter); null when the click was elsewhere in the preview */
    onEdit: (click: FrameClick | null) => void;
    handle?: MutableRefObject<PreviewFrameHandle | null>;
    children: ReactNode;
}

const FRAME_CSS = `
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;height:100%}
body{background:#eef0f3;color:#1a1a1a;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;overflow:hidden}
.pv-page{display:flex;flex-direction:column;gap:14px;padding:24px}
.pv-page i{display:block;height:12px;border-radius:6px;background:#d9dde3}
.pv-page .pv-nav{height:36px;border-radius:8px}
.pv-page .pv-hero{height:132px;border-radius:12px}
.pv-page .pv-short{width:60%}
[data-slot]{cursor:text;border-radius:3px;outline:1px dashed rgb(107 114 128 / .45);outline-offset:2px}
[data-slot]:hover,[data-slot]:focus-visible{outline:2px solid #1a56db;background:rgb(26 86 219 / .1)}
[data-slot][data-empty]{font-style:italic;opacity:.75}
[data-slot][data-invalid]{outline:2px solid #c0392b}
.masilia-consent-banner__button,.masilia-consent-modal__button,.masilia-consent-modal__close,.masilia-consent-reopen,.masilia-consent-banner__link{cursor:text}
`;

/**
 * The preview of the banner: a frame that loads the stylesheet of the banner (so it is drawn as a visitor sees it, with nothing of the
 * admin's styles in it) and in which the page draws the components of the banner through a portal. A click on a text asks for its
 * editor; nothing that acts (accept, reject, save, close, links) does anything here.
 */
export function PreviewFrame({ head, mobile, title, onEdit, handle, children }: PreviewFrameProps): React.ReactElement {
    const frame = useRef<HTMLIFrameElement>(null);
    const [body, setBody] = useState<HTMLElement | null>(null);
    /** The element that was asked for last: what takes the focus back when its editor closes */
    const lastAsked = useRef<Element | null>(null);
    const onEditRef = useRef(onEdit);
    onEditRef.current = onEdit;
    const srcDoc = useMemo(() => `<!doctype html><html><head><meta charset="utf-8">${head}<style>${FRAME_CSS}</style></head><body></body></html>`, [head]);

    useEffect(() => {
        if (handle !== undefined) {
            handle.current = {
                focusSlot: (key) => {
                    // the text that was clicked (its button, link or tab when it has none to focus), not the first one with this key
                    const asked = lastAsked.current;
                    const target = asked?.isConnected === true
                        ? (asked.closest('[tabindex], button, a[href]') as HTMLElement | null)
                        : frame.current?.contentDocument?.querySelector<HTMLElement>(`[data-slot="${key}"]`) ?? null;
                    target?.focus();
                },
            };
        }
    }, [handle]);

    useEffect(() => {
        if (body === null) {
            return undefined;
        }
        const doc = body.ownerDocument;
        const ask = (element: Element): boolean => {
            const found = slotTarget(element);
            if (found === null) {
                onEditRef.current(null);

                return false;
            }
            lastAsked.current = found.element;
            const rect = found.element.getBoundingClientRect();
            onEditRef.current({ key: found.key, rect: { left: rect.left, top: rect.top, width: rect.width, height: rect.height } });

            return true;
        };
        const onClick = (event: MouseEvent): void => {
            const element = event.target as Element | null;
            if (element === null || typeof element.closest !== 'function') {
                return;
            }
            ask(element);
            // Tabs and switches go on working; what acts on the page is not done in a preview.
            if (isInert(element)) {
                event.preventDefault();
                event.stopPropagation();
            }
        };
        const onKeyDown = (event: KeyboardEvent): void => {
            const element = event.target as Element | null;
            if (element === null || typeof element.closest !== 'function') {
                return;
            }
            if (event.key === 'Escape') {
                onEditRef.current(null);
            } else if ((event.key === 'Enter' || event.key === ' ') && element.matches('[data-slot]')) {
                event.preventDefault();
                ask(element);
            }
        };
        doc.addEventListener('click', onClick, true);
        doc.addEventListener('keydown', onKeyDown, true);

        return () => {
            doc.removeEventListener('click', onClick, true);
            doc.removeEventListener('keydown', onKeyDown, true);
        };
    }, [body]);

    return (
        <>
            <iframe
                ref={frame}
                title={title}
                srcDoc={srcDoc}
                className={`masilia-consent-preview__frame${mobile ? ' is-mobile' : ''}`}
                onLoad={() => setBody(frame.current?.contentDocument?.body ?? null)}
            />
            {body !== null ? createPortal(children, body) : null}
        </>
    );
}

/** A page for the banner to sit on: a few grey blocks, so the position and the colours are seen against something. */
export function PageBackdrop(): React.ReactElement {
    return (
        <div className="pv-page" aria-hidden="true">
            <i className="pv-nav" />
            <i className="pv-hero" />
            <i />
            <i className="pv-short" />
            <i />
            <i className="pv-short" />
        </div>
    );
}
