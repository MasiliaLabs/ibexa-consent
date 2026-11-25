import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

import { consentStore } from '../../src/bundle/Resources/public/front/services/store';
import { storageKeysToRemove } from '../../src/bundle/Resources/public/front/state/matching';

beforeEach(() => {
    consentStore.clear();
    consentStore.setOpener(null);
});

test('a listener hears each decision, and what it is given is a copy', () => {
    const heard: Record<string, boolean>[] = [];
    consentStore.onChange((choices) => heard.push(choices));

    const choices = { necessary: true, analytics: true };
    consentStore.set(choices);
    heard[0].analytics = false;

    assert.deepEqual(heard, [{ necessary: true, analytics: false }]);
    assert.equal(choices.analytics, true);
});

test('immediately also tells a listener that comes after the decision, and only then', () => {
    const early: unknown[] = [];
    consentStore.onChange((c) => early.push(c), { immediate: true });
    assert.deepEqual(early, [], 'nothing to say before a decision');

    consentStore.set({ necessary: true });
    const late: unknown[] = [];
    consentStore.onChange((c) => late.push(c), { immediate: true });
    consentStore.onChange((c) => late.push(c));
    assert.deepEqual(late, [{ necessary: true }]);
});

test('a listener that is taken away hears nothing more', () => {
    let calls = 0;
    const off = consentStore.onChange(() => { calls++; });
    consentStore.set({ necessary: true });
    off();
    consentStore.set({ necessary: true, analytics: true });

    assert.equal(calls, 1);
});

test('the panel opens through whatever the app gave, and nothing happens without an app', () => {
    consentStore.open();
    let opened = 0;
    consentStore.setOpener(() => { opened++; });
    consentStore.open();

    assert.equal(opened, 1);
});

test('the storage keys of a refused service are listed, the others kept', () => {
    const services = [
        { id: 'chat', category: 'preferences', cookies: [], storage: ['chat_*', 'chat_open'] },
        { id: 'ga4', category: 'analytics', cookies: ['_ga'] },
    ];
    const keys = ['chat_session', 'chat_open', 'other', '_ga'];

    assert.deepEqual(storageKeysToRemove(keys, services, { preferences: false, analytics: false }), ['chat_session', 'chat_open']);
    assert.deepEqual(storageKeysToRemove(keys, services, { preferences: true, analytics: false }), []);
});
