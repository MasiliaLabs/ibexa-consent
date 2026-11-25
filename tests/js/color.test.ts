import assert from 'node:assert/strict';
import { test } from 'node:test';

import { contrastRatio, readableOn } from '../../src/bundle/Resources/public/front/state/color.ts';

test('black on white is the widest contrast, a colour with itself the narrowest', () => {
    assert.equal(Math.round(contrastRatio('#000000', '#ffffff') * 100) / 100, 21);
    assert.equal(contrastRatio('#ffffff', '#000000'), contrastRatio('#000000', '#ffffff'));
    assert.equal(contrastRatio('#1A56DB', '#1a56db'), 1);
});

test('the contrast of a known pair', () => {
    // #767676 on white is the lightest grey that still passes AA (4.54:1)
    assert.equal(Math.round(contrastRatio('#767676', '#ffffff') * 100) / 100, 4.54);
});

test('a dark accent takes white text, a light one takes near black', () => {
    assert.equal(readableOn('#1A56DB'), '#ffffff');
    assert.equal(readableOn('#b00020'), '#ffffff');
    assert.equal(readableOn('#FFD700'), '#111111');
    assert.equal(readableOn('#ffffff'), '#111111');
    assert.equal(readableOn('#000000'), '#ffffff');
});

test('what is not a #RRGGBB colour has no contrast, and the text stays white', () => {
    assert.equal(contrastRatio('red', '#ffffff'), 1);
    assert.equal(contrastRatio('#abc', '#ffffff'), 1);
    assert.equal(readableOn('not a colour'), '#ffffff');
});
