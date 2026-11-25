import type { Category, Choices } from '../types/consent.types';

// What the visitor chooses: the choices at the start, after "accept all" or "reject all", after one switch, and what was taken back.

export function initialChoices(categories: Category[]): Choices {
    const choices: Choices = {};
    for (const category of categories) {
        choices[category.id] = category.required || category.default;
    }

    return choices;
}

/** Every optional category set to `value`; a required category is always on. */
export function allChoices(categories: Category[], value: boolean): Choices {
    const choices: Choices = {};
    for (const category of categories) {
        choices[category.id] = category.required ? true : value;
    }

    return choices;
}

/** The choices with one category switched; a required category cannot be switched off. */
export function toggleChoice(choices: Choices, categories: Category[], id: string): Choices {
    const category = categories.find((c) => c.id === id);
    if (!category || category.required) {
        return choices;
    }

    return { ...choices, [id]: choices[id] !== true };
}

/** Categories that were accepted and are not any more. */
export function withdrawn(before: Choices | null | undefined, after: Choices): string[] {
    return Object.keys(before ?? {}).filter((id) => before?.[id] === true && after[id] !== true);
}
