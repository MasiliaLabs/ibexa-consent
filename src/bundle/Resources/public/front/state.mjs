// What the banner decides, without React or the page: the choices after a click, and the tab that follows a key.

/** The choices with one category switched; a required category cannot be switched off. */
export function toggleChoice(choices, categories, id) {
    const category = categories.find((c) => c.id === id);
    if (!category || category.required === true) return choices;

    return { ...choices, [id]: choices[id] !== true };
}

/**
 * The tab a key moves to, or null when the key is not for the tabs. Arrows follow the reading direction (in right-to-left, "next" is
 * the left arrow), Home and End go to the ends, and the list wraps.
 */
export function nextTab(ids, active, key, dir = 'ltr') {
    const index = ids.indexOf(active);
    if (index === -1 || ids.length === 0) return null;
    const forward = dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
    const backward = dir === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
    if (key === forward) return ids[(index + 1) % ids.length];
    if (key === backward) return ids[(index - 1 + ids.length) % ids.length];
    if (key === 'Home') return ids[0];
    if (key === 'End') return ids[ids.length - 1];

    return null;
}

/** A colour the policy may set: #RRGGBB only, so it can be written in a style attribute without risk. */
export function safeAccent(value) {
    return typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test(value) ? value : null;
}
