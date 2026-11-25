import assert from 'node:assert/strict';
import { test } from 'node:test';

import { accentProblems, backgroundsFor, parseHex } from './color';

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

test('an accent is reported when the text of a button cannot be read on it, or when it hardly stands out from the background', () => {
    // a blue: white text reads well and it stands out from white
    assert.deepEqual(accentProblems('#1A56DB', 'light'), { button: false, background: [] });
    // white on a very light accent cannot be told from the background, and neither text colour reads well on a mid grey
    assert.deepEqual(accentProblems('#F5F5F5', 'light').background, ['light']);
    assert.equal(accentProblems('#777777', 'light').button, true, 'a mid grey: no text colour reaches 4.5:1');
    // a dark accent on the dark theme disappears; with the theme that follows the device, each background is checked
    assert.deepEqual(accentProblems('#222222', 'dark').background, ['dark']);
    assert.deepEqual(accentProblems('#808080', 'auto').background, []);
    assert.deepEqual(accentProblems('#FFFFFF', 'auto').background, ['light']);
    assert.deepEqual(accentProblems('#1A1A1A', 'auto').background, ['dark']);
});
