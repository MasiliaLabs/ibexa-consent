import assert from 'node:assert/strict';
import { test } from 'node:test';

import { categoryTone, languageLabel, servicesToCheck, filterCatalogue, incompleteLanguages, addCategory, addCookie, addService, canRemoveCategory, removeService, serviceKey, setServiceSetting, isDirty, removeCategory, setBannerText, setCategoryDefault, setPolicyField, setStyle, slug, toBody, updateCookie } from './doc';
import type { SiteDocument } from './types';

function doc(): SiteDocument {
    return {
        site: { identifier: 'mattcch_group', name: 'Mattcch' },
        languages: ['en', 'fr'],
        exists: true,
        published: null,
        previews: [],
        canManage: true,
        hasFront: true,
        policy: { version: 1, status: 'draft', retentionDays: 180, cookieName: 'masilia_consent', style: { position: 'bottom', layout: 'card', theme: 'light', accent: '', emphasis: 'equal', reopen: 'floating' } },
        texts: { en: { title: 'T' } },
        categories: [
            { identifier: 'necessary', required: true, defaultEnabled: true, texts: { en: { name: 'Necessary' } } },
            { identifier: 'analytics', required: false, defaultEnabled: false, texts: { en: { name: 'Analytics' } } },
        ],
        services: [],
        cookies: [],
        catalogue: [
            { identifier: 'ga4', label: 'GA4', category: 'analytics', cookies: ['_ga'], requiredSettings: ['id'], multiple: false, storage: [], details: {} },
            { identifier: 'custom', label: 'Custom script', category: 'marketing', cookies: [], requiredSettings: ['src'], multiple: true, storage: [], details: {} },
        ],
    };
}

test('a banner text is set in its language only', () => {
    const next = setBannerText(doc(), 'fr', 'title', 'Titre');
    assert.equal(next.texts.fr.title, 'Titre');
    assert.equal(next.texts.en.title, 'T');
});

test('a category gets a slug as identifier and the same one twice is ignored', () => {
    assert.equal(slug('Mesure d’audience'), 'mesure_d_audience');
    const once = addCategory(doc(), 'fr', 'Réseaux sociaux');
    assert.equal(once.categories.at(-1)?.identifier, 'reseaux_sociaux');
    assert.equal(addCategory(once, 'fr', 'Réseaux sociaux').categories.length, once.categories.length);
});

test('necessary cannot be removed, nor a category that is used', () => {
    const base = addService(doc(), 'ga4');
    assert.equal(canRemoveCategory(base, 'necessary'), false);
    assert.equal(canRemoveCategory(base, 'analytics'), false);
    assert.equal(removeCategory(base, 'analytics').categories.length, 2);
    assert.equal(removeCategory(doc(), 'analytics').categories.length, 1);
});

test('a service starts in its default category with empty required settings', () => {
    const next = addService(doc(), 'ga4');
    assert.deepEqual(next.services, [{ provider: 'ga4', instance: '', category: 'analytics', settings: { id: '' }, enabled: true }]);
    assert.equal(addService(next, 'ga4').services.length, 1);
    assert.equal(addService(doc(), 'unknown').services.length, 0);
});

test('a required category stays on by default', () => {
    assert.equal(setCategoryDefault(doc(), 'necessary', false).categories[0].defaultEnabled, true);
    assert.equal(setCategoryDefault(doc(), 'analytics', true).categories[1].defaultEnabled, true);
});

test('cookies are trimmed and not duplicated', () => {
    const next = addCookie(doc(), '  _pref_* ');
    assert.equal(next.cookies[0].pattern, '_pref_*');
    assert.equal(addCookie(next, '_pref_*').cookies.length, 1);
    assert.equal(addCookie(doc(), '   ').cookies.length, 0);
});

test('the retention is a number', () => {
    assert.equal(setPolicyField(doc(), 'retentionDays', '90').policy?.retentionDays, 90);
    assert.equal(setPolicyField(doc(), 'retentionDays', 'x').policy?.retentionDays, 0);
});

test('dirty means the body differs; the catalogue and the status do not count', () => {
    const saved = doc();
    assert.equal(isDirty(saved, doc()), false);
    assert.equal(isDirty(saved, { ...doc(), catalogue: [] }), false);
    assert.equal(isDirty(saved, setBannerText(doc(), 'en', 'title', 'Other')), true);
    assert.equal('catalogue' in toBody(saved), false);
});

test('theme and accent are part of the style, and changing them makes the document dirty', () => {
    const next = setStyle(setStyle(doc(), 'theme', 'dark'), 'accent', '#1A56DB');
    assert.equal(next.policy?.style.theme, 'dark');
    assert.equal(next.policy?.style.accent, '#1A56DB');
    assert.equal(isDirty(doc(), next), true);
});

test('the provider and the lifetime of a cookie are kept', () => {
    const next = updateCookie(addCookie(doc(), '_pref'), 0, { provider: 'Mattcch', lifetime: '1 year' });
    assert.equal(next.cookies[0].provider, 'Mattcch');
    assert.equal(next.cookies[0].lifetime, '1 year');
});

test('a provider that allows several is added with a name, each name once', () => {
    const one = addService(doc(), 'custom', 'Chat Widget');
    assert.equal(one.services[0].instance, 'chat_widget');
    assert.equal(one.services[0].category, 'analytics', 'a category a visitor can refuse when the default one is not on the site, never necessary');
    assert.equal(addService(one, 'custom', 'chat widget').services.length, 1, 'the same name twice');
    assert.equal(addService(one, 'custom', 'Maps').services.length, 2);
    assert.equal(addService(doc(), 'custom', '   ').services.length, 0, 'a name is needed');
    assert.equal(addService(doc(), 'ga4', 'ignored').services[0].instance, '', 'a provider added once has no name');
});

test('a service is changed or removed by its key, not its provider alone', () => {
    const two = addService(addService(doc(), 'custom', 'chat'), 'custom', 'maps');
    const [chat, maps] = two.services.map(serviceKey);
    assert.deepEqual([chat, maps], ['custom#chat', 'custom#maps']);

    const set = setServiceSetting(two, maps, 'src', 'https://cdn.example.org/m.js');
    assert.equal(set.services[0].settings.src, '');
    assert.equal(set.services[1].settings.src, 'https://cdn.example.org/m.js');
    assert.deepEqual(removeService(set, chat).services.map(serviceKey), ['custom#maps']);
});

test('a language of the site is incomplete when a required text or the name of a category is missing', () => {
    const base = doc();
    base.texts = { en: { title: 'T', text: 'X', accept: 'A', reject: 'R' }, fr: { title: 'T' } };
    base.categories = base.categories.map((c) => ({ ...c, texts: { en: { name: c.identifier }, fr: { name: c.identifier } } }));

    assert.deepEqual(incompleteLanguages(base), ['fr']);
    assert.deepEqual(incompleteLanguages({ ...base, texts: { ...base.texts, fr: { ...base.texts.en } } }), []);
    assert.deepEqual(incompleteLanguages({ ...base, categories: [{ ...base.categories[0], texts: { en: { name: 'x' } } }] }), ['fr'], 'a category without its name in french');
});

test('the catalogue is searched by name or cookie, filtered by category, and what is added once leaves it', () => {
    const base = doc();
    assert.deepEqual(filterCatalogue(base, '', '').map((e) => e.identifier), ['ga4', 'custom']);
    assert.deepEqual(filterCatalogue(base, 'GA4', '').map((e) => e.identifier), ['ga4']);
    assert.deepEqual(filterCatalogue(base, '_ga', '').map((e) => e.identifier), ['ga4'], 'by the name of a cookie');
    assert.deepEqual(filterCatalogue(base, '', 'marketing').map((e) => e.identifier), ['custom']);
    assert.deepEqual(filterCatalogue(base, 'zzz', ''), []);

    const added = addService(addService(base, 'ga4'), 'custom', 'chat');
    assert.deepEqual(filterCatalogue(added, '', '').map((e) => e.identifier), ['custom'], 'ga4 was added once, custom can be added again');
});

test('the four starting categories each have a colour of their own, and another category keeps the same one', () => {
    const known = ['necessary', 'analytics', 'preferences', 'marketing'].map(categoryTone);
    assert.equal(new Set(known).size, 4, 'four colours for four categories');
    assert.deepEqual(known, ['info', 'primary', 'success', 'warning']);
    for (const id of ['social_networks', 'newsletter', 'x']) {
        assert.equal(categoryTone(id), categoryTone(id), 'steady');
        assert.ok(['primary-alt', 'info', 'success', 'warning', 'primary', 'neutral'].includes(categoryTone(id)));
    }
    assert.notEqual(new Set(['social_networks', 'newsletter', 'a_b', 'maps', 'video', 'chat'].map(categoryTone)).size, 1, 'not all the same');
});

test('what a file brings from its environment is listed per enabled service that has a setting', () => {
    const base = doc();
    const withServices: SiteDocument = {
        ...base,
        services: [
            { provider: 'ga4', instance: '', category: 'analytics', settings: { id: 'G-ABC123' }, enabled: true },
            { provider: 'custom', instance: 'chat', category: 'marketing', settings: { src: 'https://chat.example/x.js', note: '' }, enabled: true },
            { provider: 'matomo', instance: '', category: 'analytics', settings: { id: '7' }, enabled: false },
            { provider: 'youtube', instance: '', category: 'media', settings: {}, enabled: true },
        ],
    };

    assert.deepEqual(servicesToCheck(withServices), ['GA4: id=G-ABC123', 'Custom script · chat: src=https://chat.example/x.js']);
    assert.deepEqual(servicesToCheck(base), []);
});

test('a language is named in the language of the admin, and left as its code when it is not known', () => {
    assert.equal(languageLabel('fr', 'en'), 'French (fr)');
    assert.equal(languageLabel('fr', 'fr'), 'français (fr)');
    assert.equal(languageLabel('not a language code', 'en'), 'not a language code');
});
