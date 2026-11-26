/** What the accent colour of the banner can and cannot do. (Parsing what is typed is the kit's: `@masilia-admin-kit/color`.) */

import { contrastRatio, readableOn } from '../../front/state/color';

/** What is hard to see with an accent colour on a theme: the text of the buttons on the accent (WCAG AA for text: 4.5), and the accent itself against the background (3, for an element of the interface). */
export interface AccentProblems {
    /** The text of a button is hard to read on the accent */
    button: boolean;
    /** The accent hardly stands out from the background of these themes (their names) */
    background: string[];
}

export function accentProblems(accent: string, theme: string): AccentProblems {
    return {
        button: contrastRatio(accent, readableOn(accent)) < 4.5,
        background: backgroundsFor(theme).filter((background) => contrastRatio(accent, background.color) < 3).map((background) => background.name),
    };
}

/** Colours to start from: a blue, a green, a red, a violet, an orange and a near black. */
export const SWATCHES = ['#1A56DB', '#0E7C66', '#B00020', '#7C3AED', '#C2410C', '#111827'] as const;

/** The backgrounds the banner is drawn on, by theme (the tokens of the front): what an accent used as a text colour must stand out from. */
export function backgroundsFor(theme: string): { name: string; color: string }[] {
    const light = { name: 'light', color: '#FFFFFF' };
    const dark = { name: 'dark', color: '#1A1A1A' };

    return theme === 'dark' ? [dark] : theme === 'auto' ? [light, dark] : [light];
}
