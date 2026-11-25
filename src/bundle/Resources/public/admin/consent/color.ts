/** The accent colour as an editor types or picks it. The server takes #RRGGBB only (a colour is written in a style attribute). */

/** The colour written as #RRGGBB (upper case), or null when the text is not one. A missing "#" is forgiven; the short form "#abc" is not. */
export function parseHex(input: string): string | null {
    const match = /^#?([0-9a-fA-F]{6})$/.exec(input.trim());

    return match === null ? null : `#${match[1].toUpperCase()}`;
}

/** Colours to start from: a blue, a green, a red, a violet, an orange and a near black. */
export const SWATCHES = ['#1A56DB', '#0E7C66', '#B00020', '#7C3AED', '#C2410C', '#111827'] as const;

/** The backgrounds the banner is drawn on, by theme (the tokens of the front): what an accent used as a text colour must stand out from. */
export function backgroundsFor(theme: string): { name: string; color: string }[] {
    const light = { name: 'light', color: '#FFFFFF' };
    const dark = { name: 'dark', color: '#1A1A1A' };

    return theme === 'dark' ? [dark] : theme === 'auto' ? [light, dark] : [light];
}
