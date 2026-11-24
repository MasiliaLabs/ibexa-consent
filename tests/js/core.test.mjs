import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    allChoices, buildCookie, consentModeFor, cookieNames, cookiesToRemove, initialChoices, isCurrent, matchesPattern,
    parseCookie, readCookie, serializeCookie, withdrawn,
} from '../../src/bundle/Resources/public/front/core.mjs';

const categories = [
    { id: 'necessary', required: true, default: true },
    { id: 'analytics', required: false, default: false },
    { id: 'marketing', required: false, default: false },
];
const services = [
    { id: 'ga4', category: 'analytics', cookies: ['_ga', '_ga_*'] },
    { id: 'youtube', category: 'marketing', cookies: ['YSC'] },
];

test('the cookie round trips and a broken one is ignored', () => {
    const value = serializeCookie(2, { analytics: true }, 1_700_000_000_000);
    assert.deepEqual(parseCookie(value), { v: 2, c: { analytics: true }, t: 1_700_000_000 });
    assert.equal(parseCookie('nope'), null);
    assert.equal(parseCookie('{"v":"x"}'), null);
    assert.equal(parseCookie(null), null);
});

test('a new version of the policy asks again', () => {
    assert.equal(isCurrent({ v: 1, c: {} }, 1), true);
    assert.equal(isCurrent({ v: 1, c: {} }, 2), false);
    assert.equal(isCurrent(null, 1), false);
});

test('only the necessary category is on by default, and it cannot be refused', () => {
    assert.deepEqual(initialChoices(categories), { necessary: true, analytics: false, marketing: false });
    assert.deepEqual(allChoices(categories, false), { necessary: true, analytics: false, marketing: false });
    assert.deepEqual(allChoices(categories, true), { necessary: true, analytics: true, marketing: true });
});

test('patterns end with a star or match exactly', () => {
    assert.equal(matchesPattern('_ga_ABC', '_ga_*'), true);
    assert.equal(matchesPattern('_gat', '_ga'), false);
    assert.equal(matchesPattern('_ga', '_ga'), true);
});

test('the cookies of a refused service are removed, the others kept', () => {
    const names = ['_ga', '_ga_ABC', 'YSC', 'PHPSESSID'];
    assert.deepEqual(cookiesToRemove(names, services, { analytics: false, marketing: true }), ['_ga', '_ga_ABC']);
    assert.deepEqual(cookiesToRemove(names, services, { analytics: true, marketing: true }), []);
});

test('withdrawn lists what was accepted and is not any more', () => {
    assert.deepEqual(withdrawn({ analytics: true, marketing: true }, { analytics: false, marketing: true }), ['analytics']);
    assert.deepEqual(withdrawn(null, { analytics: true }), []);
});

test('the cookie string is read and built', () => {
    assert.equal(readCookie('a=1; masilia_consent=%7B%22v%22%3A1%7D', 'masilia_consent'), '{"v":1}');
    assert.equal(readCookie('a=1', 'b'), null);
    assert.equal(readCookie('masilia_consent=%E0%A4%A', 'masilia_consent'), null);
    assert.deepEqual(cookieNames('a=1; b=2;'), ['a', 'b']);
    const built = buildCookie('c', '{"v":1}', { days: 2, domain: 'example.org', secure: true });
    assert.match(built, /^c=%7B%22v%22%3A1%7D; Max-Age=172800; Path=\/; SameSite=Lax; Domain=example\.org; Secure$/);
});

test('google consent mode follows the categories', () => {
    const mode = consentModeFor({ analytics: true, marketing: false });
    assert.equal(mode.analytics_storage, 'granted');
    assert.equal(mode.ad_storage, 'denied');
    assert.equal(mode.ad_user_data, 'denied');
    assert.equal(mode.security_storage, 'granted');
});
