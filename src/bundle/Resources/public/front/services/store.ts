import type { Choices } from '../types/consent.types';

// What the page can know and ask of the banner, kept apart from the app so that it exists as soon as the script is loaded (before the
// configuration is fetched): the choices once they are known, who to tell when they change, and how to open the panel.

type Listener = (choices: Choices) => void;

let current: Choices | null = null;
let opener: (() => void) | null = null;
const listeners = new Set<Listener>();

export const consentStore = {
    get(): Choices | null {
        return current;
    },

    /** The visitor has decided (or his earlier decision was read): everyone listening is told. */
    set(choices: Choices): void {
        current = choices;
        listeners.forEach((listener) => listener({ ...choices }));
    },

    /** Back to "not decided", without telling anyone (a new version of the policy asks again, an app is taken away). */
    clear(): void {
        current = null;
    },

    onChange(callback: Listener, options: { immediate?: boolean } = {}): () => void {
        listeners.add(callback);
        if (options.immediate === true && current !== null) {
            callback({ ...current });
        }

        return () => {
            listeners.delete(callback);
        };
    },

    setOpener(open: (() => void) | null): void {
        opener = open;
    },

    open(): void {
        opener?.();
    },
};
