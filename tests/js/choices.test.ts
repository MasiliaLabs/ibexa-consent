import assert from 'node:assert/strict';
import { test } from 'node:test';

import { allChoices, initialChoices, toggleChoice, withdrawn } from '../../src/bundle/Resources/public/front/state/choices';
import type { Category } from '../../src/bundle/Resources/public/front/types/consent.types';

const category = (id: string, required: boolean, def = false): Category => ({ id, required, default: def, name: id, description: '', cookies: [] });
const categories = [category('necessary', true, true), category('analytics', false), category('marketing', false)];

test('only the necessary category is on at the start', () => {
    assert.deepEqual(initialChoices(categories), { necessary: true, analytics: false, marketing: false });
});

test('"reject all" cannot refuse a required category, "accept all" accepts the rest', () => {
    assert.deepEqual(allChoices(categories, false), { necessary: true, analytics: false, marketing: false });
    assert.deepEqual(allChoices(categories, true), { necessary: true, analytics: true, marketing: true });
});

test('a category is switched on and off, but a required one is not', () => {
    const on = toggleChoice({ necessary: true, analytics: false }, categories, 'analytics');
    assert.equal(on.analytics, true);
    assert.equal(toggleChoice(on, categories, 'analytics').analytics, false);
    assert.deepEqual(toggleChoice({ necessary: true }, categories, 'necessary'), { necessary: true });
    assert.deepEqual(toggleChoice({ necessary: true }, categories, 'unknown'), { necessary: true });
});

test('withdrawn lists what was accepted and is not any more', () => {
    assert.deepEqual(withdrawn({ analytics: true, marketing: true }, { analytics: false, marketing: true }), ['analytics']);
    assert.deepEqual(withdrawn(null, { analytics: true }), []);
});
