import assert from 'node:assert/strict';
import { test } from 'node:test';

import { nextTab, safeAccent, toggleChoice } from '../../src/bundle/Resources/public/front/state.mjs';

const categories = [
    { id: 'necessary', required: true },
    { id: 'analytics', required: false },
];

test('a category is switched on and off, but a required one is not', () => {
    const on = toggleChoice({ necessary: true, analytics: false }, categories, 'analytics');
    assert.equal(on.analytics, true);
    assert.equal(toggleChoice(on, categories, 'analytics').analytics, false);
    assert.deepEqual(toggleChoice({ necessary: true }, categories, 'necessary'), { necessary: true });
    assert.deepEqual(toggleChoice({ necessary: true }, categories, 'unknown'), { necessary: true });
});

test('arrows move between tabs and wrap around', () => {
    const ids = ['overview', 'necessary', 'analytics'];
    assert.equal(nextTab(ids, 'overview', 'ArrowRight'), 'necessary');
    assert.equal(nextTab(ids, 'analytics', 'ArrowRight'), 'overview');
    assert.equal(nextTab(ids, 'overview', 'ArrowLeft'), 'analytics');
    assert.equal(nextTab(ids, 'necessary', 'Home'), 'overview');
    assert.equal(nextTab(ids, 'necessary', 'End'), 'analytics');
});

test('in right-to-left the arrows are the other way round', () => {
    const ids = ['overview', 'necessary', 'analytics'];
    assert.equal(nextTab(ids, 'overview', 'ArrowLeft', 'rtl'), 'necessary');
    assert.equal(nextTab(ids, 'overview', 'ArrowRight', 'rtl'), 'analytics');
});

test('other keys and unknown tabs do nothing', () => {
    assert.equal(nextTab(['a', 'b'], 'a', 'Enter'), null);
    assert.equal(nextTab(['a', 'b'], 'zzz', 'ArrowRight'), null);
    assert.equal(nextTab([], 'a', 'ArrowRight'), null);
});

test('only a six-digit hex colour is accepted as accent', () => {
    assert.equal(safeAccent('#1A56db'), '#1A56db');
    assert.equal(safeAccent('red'), null);
    assert.equal(safeAccent('#fff'), null);
    assert.equal(safeAccent('#123456; background:url(x)'), null);
    assert.equal(safeAccent(undefined), null);
});
