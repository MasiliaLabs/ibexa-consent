/** Colours of the banner: what is readable on the accent, and how well two colours stand out from each other (WCAG 2.1). */

function channels(hex: string): [number, number, number] | null {
    const match = /^#([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/.exec(hex);

    return match === null ? null : [parseInt(match[1], 16), parseInt(match[2], 16), parseInt(match[3], 16)];
}

function luminance([r, g, b]: [number, number, number]): number {
    const linear = (value: number): number => {
        const c = value / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    };

    return 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b);
}

/** The contrast of two #RRGGBB colours, from 1 (the same) to 21 (black on white); 1 when one of them is not a colour. */
export function contrastRatio(a: string, b: string): number {
    const first = channels(a);
    const second = channels(b);
    if (first === null || second === null) {
        return 1;
    }
    const [light, dark] = [luminance(first), luminance(second)].sort((x, y) => y - x);

    return (light + 0.05) / (dark + 0.05);
}

/** The colour of a text on a background: white or near black, whichever stands out more. */
export function readableOn(background: string): '#ffffff' | '#111111' {
    return contrastRatio(background, '#ffffff') >= contrastRatio(background, '#111111') ? '#ffffff' : '#111111';
}
