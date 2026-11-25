import assert from 'node:assert/strict';
import { test } from 'node:test';

import { JSDOM } from 'jsdom';

import { isInert, slotTarget } from '../../src/bundle/Resources/public/admin/consent/frameEvents.ts';

// The markup of the banner and of the panel as the components draw it, with the slots the preview puts around the texts.
const BANNER = `
<div class="masilia-consent-banner">
  <h2><span id="title" data-slot="text:title">Title</span></h2>
  <p>Text <a id="link" class="masilia-consent-banner__link" href="/privacy"><span data-slot="text:policy_label">Policy</span></a></p>
  <button id="reject" data-action="reject"><span data-slot="text:reject">Reject</span></button>
  <button id="accept" data-action="accept"><span data-slot="text:accept">Accept</span></button>
  <div id="blank">page</div>
</div>
<div class="masilia-consent-modal">
  <button id="close" class="masilia-consent-modal__close"><svg><path id="cross"/></svg></button>
  <div role="tablist">
    <button id="tab-overview" role="tab"><span data-slot="text:overview">Overview</span></button>
    <button id="tab-analytics" role="tab"><span id="tab-name" data-slot="category:analytics:name">Analytics</span></button>
  </div>
  <label class="masilia-consent-toggle"><input id="toggle" type="checkbox"></label>
</div>
<button id="reopen" class="masilia-consent-reopen"><svg><path id="cookie"/></svg></button>`;

const { document } = new JSDOM(`<!doctype html><body>${BANNER}</body>`).window;
const el = (id: string): Element => document.getElementById(id) as Element;

test('a click on a text is about that text', () => {
    assert.equal(slotTarget(el('title'))?.key, 'text:title');
    assert.equal(slotTarget(el('tab-name'))?.key, 'category:analytics:name');
});

test('a click on a button or a link, wherever on it, is about its text', () => {
    assert.equal(slotTarget(el('accept'))?.key, 'text:accept');
    assert.equal(slotTarget(el('reject'))?.key, 'text:reject');
    assert.equal(slotTarget(el('link'))?.key, 'text:policy_label');
    assert.equal(slotTarget(el('accept'))?.element, el('accept').querySelector('[data-slot]'));
});

test('the close button and the reopen button have no text to see: they stand for their label', () => {
    assert.equal(slotTarget(el('close'))?.key, 'text:close');
    assert.equal(slotTarget(el('cross'))?.key, 'text:close', 'a click on the drawing inside the button');
    assert.equal(slotTarget(el('reopen'))?.key, 'text:manage');
    assert.equal(slotTarget(el('cookie'))?.key, 'text:manage');
});

test('a click elsewhere is about no text', () => {
    assert.equal(slotTarget(el('blank')), null);
    assert.equal(slotTarget(el('toggle')), null);
});

test('what would choose, follow a link or close is stopped; tabs and switches are not', () => {
    for (const id of ['accept', 'reject', 'link', 'close', 'cross', 'reopen', 'cookie']) {
        assert.equal(isInert(el(id)), true, id);
    }
    assert.equal(isInert(el('title')), false);
    assert.equal(isInert(el('blank')), false);
    assert.equal(isInert(el('toggle')), false, 'a switch of the panel still switches');
    assert.equal(isInert(el('tab-overview')), false, 'a tab still switches');
    assert.equal(isInert(el('tab-name')), false, 'also on the text of a tab');
});
