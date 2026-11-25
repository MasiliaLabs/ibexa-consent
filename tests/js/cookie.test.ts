import assert from 'node:assert/strict';
import { test } from 'node:test';

import { buildCookie, cookieNames, isCurrent, parseCookie, readCookie, serializeCookie } from '../../src/bundle/Resources/public/front/state/cookie';

test('the cookie round trips and a broken one is ignored', () => {
    const value = serializeCookie(2, { analytics: true }, 1_700_000_000_000);
    assert.deepEqual(parseCookie(value), { v: 2, c: { analytics: true }, t: 1_700_000_000 });
    assert.equal(parseCookie('nope'), null);
    assert.equal(parseCookie('{"v":"x"}'), null);
    assert.equal(parseCookie(null), null);
});

test('a new version of the policy asks again', () => {
    assert.equal(isCurrent({ v: 1, c: {}, t: 0 }, 1), true);
    assert.equal(isCurrent({ v: 1, c: {}, t: 0 }, 2), false);
    assert.equal(isCurrent(null, 1), false);
});

test('the cookie string is read and built', () => {
    assert.equal(readCookie('a=1; masilia_consent=%7B%22v%22%3A1%7D', 'masilia_consent'), '{"v":1}');
    assert.equal(readCookie('a=1', 'b'), null);
    assert.equal(readCookie('masilia_consent=%E0%A4%A', 'masilia_consent'), null, 'a badly encoded cookie is a cookie never given');
    assert.deepEqual(cookieNames('a=1; b=2;'), ['a', 'b']);
    const built = buildCookie('c', '{"v":1}', { days: 2, domain: 'example.org', secure: true });
    assert.match(built, /^c=%7B%22v%22%3A1%7D; Max-Age=172800; Path=\/; SameSite=Lax; Domain=example\.org; Secure$/);
    assert.doesNotMatch(buildCookie('c', 'x', { days: 1, domain: null }), /Domain|Secure/);
});
