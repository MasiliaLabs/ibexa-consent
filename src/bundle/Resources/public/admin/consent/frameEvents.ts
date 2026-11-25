/**
 * What a click or a key in the preview means. Plain DOM, no framework: the frame listens in the capture phase and asks here.
 */

export interface SlotTarget {
    key: string;
    element: Element;
}

/** What a click in the preview must not do: choosing, following a link, closing. Tabs and switches of the panel are left alone. */
const INERT = '[data-action], a[href], .masilia-consent-modal__close, .masilia-consent-reopen';

/**
 * The text a click is about: the text under the pointer; else, for a button or a link, its text, wherever on it the click fell; else
 * the two buttons whose text is only read aloud (the close button of the panel, the button that reopens it).
 */
export function slotTarget(element: Element): SlotTarget | null {
    const slot = element.closest('[data-slot]');
    if (slot !== null) {
        return { key: slot.getAttribute('data-slot') ?? '', element: slot };
    }
    const inner = element.closest('[data-action], a[href]')?.querySelector('[data-slot]');
    if (inner) {
        return { key: inner.getAttribute('data-slot') ?? '', element: inner };
    }
    const close = element.closest('.masilia-consent-modal__close');
    if (close !== null) {
        return { key: 'text:close', element: close };
    }
    const reopen = element.closest('.masilia-consent-reopen');

    return reopen === null ? null : { key: 'text:manage', element: reopen };
}

/** Is what was clicked something that would act on the page? Then the preview stops it. A tab, even one that holds a text, still switches. */
export function isInert(element: Element): boolean {
    return element.closest(INERT) !== null && element.closest('[role=tab]') === null;
}
