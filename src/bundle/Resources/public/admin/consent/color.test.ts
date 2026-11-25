import assert from 'node:assert/strict';
import { test } from 'node:test';

import { backgroundsFor, parseHex } from './color';

test('a colour is #RRGGBB, upper case; the short form and the rest are refused', () => {
    assert.equal(parseHex('#AABBCC'), '#AABBCC');
    assert.equal(parseHex('#aabbcc'), '#AABBCC');
    assert.equal(parseHex('  #1a56db '), '#1A56DB');
    assert.equal(parseHex('1a56db'), '#1A56DB', 'the # is forgiven');
    assert.equal(parseHex('#abc'), null);
    assert.equal(parseHex('#12345'), null);
    assert.equal(parseHex('#1234567'), null);
    assert.equal(parseHex('#GGGGGG'), null);
    assert.equal(parseHex('red'), null);
    assert.equal(parseHex(''), null);
    assert.equal(parseHex('#fff; background: url(x)'), null);
});

test('the backgrounds an accent must stand out from follow the theme', () => {
    assert.deepEqual(backgroundsFor('light').map((b) => b.name), ['light']);
    assert.deepEqual(backgroundsFor('dark').map((b) => b.name), ['dark']);
    assert.deepEqual(backgroundsFor('auto').map((b) => b.name), ['light', 'dark']);
    assert.deepEqual(backgroundsFor('whatever').map((b) => b.name), ['light']);
});
