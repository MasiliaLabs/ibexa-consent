import assert from 'node:assert/strict';
import { test } from 'node:test';

import { isRequiredSlot, isRtl, parseSlotKey, pickText, previewConfig, setSlot, slotKey, slotProblemPaths, slotValue } from './preview';
import type { SiteDocument } from './types';

function doc(): SiteDocument {
    return {
        site: { identifier: 'mattcch_group', name: 'Mattcch' },
        languages: ['en', 'fr', 'ar'],
        exists: true,
        published: null,
        previews: [],
        canManage: true,
        hasFront: true,
        policy: { version: 3, status: 'draft', retentionDays: 180, cookieName: 'masilia_consent', style: { position: 'bottom-left', layout: 'bar', theme: 'dark', accent: '#1A56DB', emphasis: 'equal', reopen: 'floating' } },
        texts: {
            en: { title: 'We value your privacy', text: 'Text', accept: 'Accept', reject: 'Reject', customize: 'Customize' },
            fr: { title: 'Votre vie privée', accept: 'Accepter' },
        },
        categories: [
            { identifier: 'necessary', required: true, defaultEnabled: true, texts: { en: { name: 'Necessary', description: 'Needed' }, fr: { name: 'Nécessaires' } } },
            { identifier: 'analytics', required: false, defaultEnabled: false, texts: { en: { name: 'Analytics', description: 'Audience' } } },
        ],
        services: [
            { provider: 'ga4', instance: '', category: 'analytics', settings: { id: 'G-1' }, enabled: true },
            { provider: 'hotjar', instance: '', category: 'analytics', settings: {}, enabled: false },
        ],
        cookies: [{ pattern: 'my_pref', category: 'necessary', provider: 'Us', lifetime: '1 year', texts: { fr: { description: 'Ma préférence' } } }],
        catalogue: [
            { identifier: 'ga4', label: 'Google Analytics 4', category: 'analytics', cookies: ['_ga', '_ga_*'], requiredSettings: ['id'], multiple: false, storage: ['ga_opt'], details: { _ga: { purpose: { en: 'Tells visitors apart', fr: 'Distingue les visiteurs' }, expiry: { en: '2 years', fr: '2 ans' } } } },
            { identifier: 'hotjar', label: 'Hotjar', category: 'analytics', cookies: ['_hj*'], requiredSettings: ['id'], multiple: false, storage: [], details: {} },
        ],
    };
}

const mark = (slot: { kind: string; key: string; id?: string }): string => `[${slot.kind === 'text' ? slot.key : `${slot.id}.${slot.key}`}]`;

test('the configuration of the preview has the categories, the style and the direction of the language', () => {
    const config = previewConfig(doc(), 'ar', mark);
    assert.ok(config);
    assert.equal(config.dir, 'rtl');
    assert.equal(config.language, 'ar');
    assert.equal(config.version, 3);
    assert.equal(config.preview, true);
    assert.deepEqual(config.style, { position: 'bottom-left', layout: 'bar', theme: 'dark', accent: '#1A56DB', emphasis: 'equal', reopen: 'floating' });
    assert.deepEqual(config.categories.map((c) => [c.id, c.required, c.default]), [['necessary', true, true], ['analytics', false, false]]);
    assert.equal(previewConfig(doc(), 'en', mark)?.dir, 'ltr');
});

test('a text that is not written is replaced by its mark, and the link to the policy is drawn without an address', () => {
    const config = previewConfig(doc(), 'fr', mark);
    assert.ok(config);
    assert.equal(config.texts.title, 'Votre vie privée');
    assert.equal(config.texts.reject, '[reject]', 'not written in French: the place is drawn');
    assert.equal(config.texts.policy_url, '#');
    assert.equal(config.categories[0].name, 'Nécessaires');
    assert.equal(config.categories[0].description, '[necessary.description]');
});

test('the cookies of a category are those of its services and of the cookies written by hand, with their details in the language', () => {
    const en = previewConfig(doc(), 'en', mark)?.categories;
    assert.deepEqual(en?.find((c) => c.id === 'analytics')?.cookies, [
        { name: '_ga', provider: 'Google Analytics 4', purpose: 'Tells visitors apart', expiry: '2 years' },
        { name: '_ga_*', provider: 'Google Analytics 4', purpose: '', expiry: '' },
        { name: 'ga_opt', provider: 'Google Analytics 4', purpose: '', expiry: '' },
    ]);
    const fr = previewConfig(doc(), 'fr', mark)?.categories;
    assert.equal(fr?.find((c) => c.id === 'analytics')?.cookies[0].purpose, 'Distingue les visiteurs');
    assert.deepEqual(fr?.find((c) => c.id === 'necessary')?.cookies, [{ name: 'my_pref', provider: 'Us', purpose: 'Ma préférence', expiry: '1 year' }]);
    assert.ok(!en?.flatMap((c) => c.cookies).some((c) => c.name.startsWith('_hj')), 'a service that is switched off lists nothing');
});

test('there is nothing to draw without a policy', () => {
    assert.equal(previewConfig({ ...doc(), policy: null }, 'en', mark), null);
});

test('a slot leads to its field and back', () => {
    for (const key of ['text:title', 'text:col_expiry', 'category:analytics:name', 'category:analytics:description']) {
        const slot = parseSlotKey(key);
        assert.ok(slot, key);
        assert.equal(slotKey(slot), key);
    }
    assert.equal(parseSlotKey('text:nope'), null);
    assert.equal(parseSlotKey('category:analytics:icon'), null);
    assert.equal(parseSlotKey('whatever'), null);
    assert.equal(parseSlotKey(undefined), null);
});

test('a slot is read and written in its language only, and nothing else of the document moves', () => {
    const before = doc();
    assert.equal(slotValue(before, 'fr', { kind: 'text', key: 'title' }), 'Votre vie privée');
    assert.equal(slotValue(before, 'fr', { kind: 'text', key: 'reject' }), '');
    assert.equal(slotValue(before, 'en', { kind: 'category', id: 'analytics', key: 'name' }), 'Analytics');
    assert.equal(slotValue(before, 'en', { kind: 'category', id: 'nope', key: 'name' }), '');

    const text = setSlot(before, 'fr', { kind: 'text', key: 'reject' }, 'Refuser');
    assert.equal(text.texts.fr.reject, 'Refuser');
    assert.equal(text.texts.en.reject, 'Reject');
    assert.deepEqual(text.categories, before.categories);

    const category = setSlot(before, 'fr', { kind: 'category', id: 'analytics', key: 'name' }, 'Mesure');
    assert.equal(category.categories[1].texts.fr.name, 'Mesure');
    assert.equal(category.categories[1].texts.en.name, 'Analytics');
    assert.equal(category.categories[0], before.categories[0], 'the other category is the same object');
    assert.deepEqual(category.texts, before.texts);
});

test('the text of a language, else English, else the first one written', () => {
    assert.equal(pickText({ en: 'Hello', fr: 'Bonjour' }, 'fr'), 'Bonjour');
    assert.equal(pickText({ en: 'Hello' }, 'fr'), 'Hello');
    assert.equal(pickText({ de: 'Hallo' }, 'fr'), 'Hallo');
    assert.equal(pickText({}, 'fr'), '');
    assert.equal(pickText(undefined, 'fr'), '');
});

test('the languages written from right to left', () => {
    assert.deepEqual(['ar', 'he', 'fa', 'ur', 'en', 'fr'].map(isRtl), [true, true, true, true, false, false]);
});

test('the problems of a slot are looked up where the validator of the server writes them', () => {
    const d = doc();
    // a text of the banner: texts.<language>.<key>
    assert.deepEqual(slotProblemPaths(d, 'fr', { kind: 'text', key: 'reject' }), ['texts.fr.reject']);
    // the name of a category: needed in a language to publish, needed in at least one to save
    assert.deepEqual(slotProblemPaths(d, 'fr', { kind: 'category', id: 'analytics', key: 'name' }), ['categories.1.texts.fr.name', 'categories.1.texts']);
    assert.deepEqual(slotProblemPaths(d, 'en', { kind: 'category', id: 'necessary', key: 'name' }), ['categories.0.texts.en.name', 'categories.0.texts']);
    // a description is never refused, and a category that is not there has nothing
    assert.deepEqual(slotProblemPaths(d, 'fr', { kind: 'category', id: 'analytics', key: 'description' }), []);
    assert.deepEqual(slotProblemPaths(d, 'fr', { kind: 'category', id: 'nope', key: 'name' }), []);
});

test('the texts a policy is published with are the four of the banner and the names of the categories', () => {
    for (const key of ['title', 'text', 'accept', 'reject'] as const) assert.equal(isRequiredSlot({ kind: 'text', key }), true, key);
    for (const key of ['customize', 'save', 'intro', 'policy_label', 'close'] as const) assert.equal(isRequiredSlot({ kind: 'text', key }), false, key);
    assert.equal(isRequiredSlot({ kind: 'category', id: 'analytics', key: 'name' }), true);
    assert.equal(isRequiredSlot({ kind: 'category', id: 'analytics', key: 'description' }), false);
});
