import { useEffect } from 'react';
import type { RefObject } from 'react';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * A dialog that keeps the focus: it goes to the first control when the dialog opens, Tab and Shift+Tab stay inside, Escape closes, and the
 * control that opened it gets the focus back (the link that reopens the panel when that control is gone with the banner).
 */
export function useFocusTrap(container: RefObject<HTMLElement | null>, onEscape: () => void, enabled = true): void {
    useEffect(() => {
        const element = container.current;
        if (!enabled || element === null) {
            return undefined;
        }
        const opener = document.activeElement as HTMLElement | null;
        element.querySelector<HTMLElement>(FOCUSABLE)?.focus();

        const onKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                onEscape();

                return;
            }
            if (event.key !== 'Tab') {
                return;
            }
            const items = [...element.querySelectorAll<HTMLElement>(FOCUSABLE)];
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };
        element.addEventListener('keydown', onKeyDown);

        return () => {
            element.removeEventListener('keydown', onKeyDown);
            const back = opener?.isConnected ? opener : document.querySelector<HTMLElement>('[data-masilia-consent-open]');
            back?.focus?.();
        };
        // the dialog is set up once, when it opens
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);
}
