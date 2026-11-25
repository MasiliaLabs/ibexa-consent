import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { after, before, test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { build } from 'esbuild';
import { JSDOM, VirtualConsole } from 'jsdom';

// The banner as a browser runs it: the real entry (index.ts) is bundled the way Encore bundles it (React API on Preact), loaded by a
// <script data-masilia-consent data-api> in a page that holds a Google Analytics script back, and driven through its screens.

const front = fileURLToPath(new URL('../../src/bundle/Resources/public/front/', import.meta.url));
const config = JSON.parse(readFileSync(new URL('./fixtures/config.json', import.meta.url), 'utf8'));
let bundle = '';

before(async () => {
    const result = await build({
        entryPoints: [`${front}index.ts`],
        bundle: true,
        write: false,
        format: 'iife',
        platform: 'browser',
        loader: { '.css': 'empty' },
        tsconfig: `${front}tsconfig.json`,
        logLevel: 'silent',
    });
    bundle = result.outputFiles[0].text;
});

const PAGE = `<!doctype html><html lang="en"><body><main>
<script type="text/plain" data-consent-category="analytics" data-consent-service="ga4" data-src="https://www.googletagmanager.com/gtag/js?id=G-TEST" data-async>window.ga4ran = true;</script>
<iframe data-consent-category="marketing" data-consent-src="https://www.youtube.com/embed/x" title="video"></iframe>
<img id="pixel" data-consent-category="marketing" data-consent-src="https://tracker.example.org/p.gif" alt="">
<link id="font" rel="stylesheet" data-consent-category="analytics" data-consent-href="https://fonts.example.org/f.css">
<video id="clip"><source id="clip-source" data-consent-category="marketing" data-consent-src="https://cdn.example.org/clip.mp4"></video>
<template id="widget" data-consent-category="marketing"><div id="widget-box">Widget</div><script>window.widgetRan = true;</script></template>
</main></body></html>`;

/** A page with the banner loaded by its script tag; `answer` is what the API gives (a config, or a status for a failure). */
async function open(answer = config, url = 'https://mattcch.test/') {
    const reloads = { count: 0 };
    const logs = [];
    const errors = [];
    const virtualConsole = new VirtualConsole();
    virtualConsole.on('jsdomError', (e) => (/navigation/i.test(e.message) ? reloads.count++ : errors.push(e.message)));
    const dom = new JSDOM(PAGE, { url, runScripts: 'dangerously', pretendToBeVisual: true, virtualConsole });
    const { window } = dom;
    window.fetch = async () => (typeof answer === 'number' ? { ok: false, status: answer, json: async () => null } : { ok: true, status: 200, json: async () => answer });
    window.navigator.sendBeacon = (to, blob) => { logs.push({ to, blob }); return true; };
    const script = window.document.createElement('script');
    script.setAttribute('data-masilia-consent', '');
    script.setAttribute('data-api', '/masilia/consent/config');
    script.text = bundle;
    window.document.body.appendChild(script);

    const one = (s) => window.document.querySelector(s);
    const all = (s) => [...window.document.querySelectorAll(s)];
    const wait = (ms = 30) => new Promise((r) => setTimeout(r, ms));
    const until = async (check) => { for (let i = 0; i < 40 && !check(); i++) await wait(25); };
    const click = async (el) => { el.dispatchEvent(new window.MouseEvent('click', { bubbles: true })); await wait(); };
    const key = async (el, k) => { el.dispatchEvent(new window.KeyboardEvent('keydown', { key: k, bubbles: true })); await wait(); };
    const live = () => all('script[src*="googletagmanager"]').filter((s) => s.type !== 'text/plain').length;

    return { window, one, all, wait, until, click, key, live, reloads, logs, errors, dom };
}

const dispose = [];
after(() => dispose.forEach((p) => p.window.close()));
const page = async (...args) => { const p = await open(...args); dispose.push(p); return p; };

test('the banner starts from its script tag, reads the configuration by API and holds the services back', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.wait(200); // the effects of the app run just after the first render

    assert.ok(p.one('.masilia-consent-banner'), 'the banner is shown');
    assert.equal(p.one('.masilia-consent-banner__title').textContent, 'We value your privacy');
    assert.equal(p.live(), 0, 'nothing of Google runs before a choice');
    assert.equal(p.window.ga4ran, undefined);
    assert.equal(p.window.document.cookie, '');
    assert.deepEqual(JSON.parse(JSON.stringify([...p.window.dataLayer[0]].slice(0, 2))), ['consent', 'default']);
    assert.equal(p.one('.masilia-consent')?.dataset.theme, 'dark', 'the theme of the policy is on the element of the app');
    assert.equal(p.one('.masilia-consent').style.getPropertyValue('--mc-accent'), '#1A56DB');
    assert.ok(p.one('.masilia-consent-hold'), 'a held frame has its "accept to see" button');
    assert.deepEqual(p.errors, []);
});

test('with no configuration to show (not published, or the network fails) nothing is drawn and everything stays held', async () => {
    const p = await page(404);
    await p.wait(200);

    assert.equal(p.one('.masilia-consent-banner'), null);
    assert.equal(p.live(), 0);
});

test('the panel: tabs by keyboard, the cookies of a category, Escape closes, the banner stays', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=customize]'));

    const tabs = () => p.all('.masilia-consent-modal [role=tab]');
    assert.deepEqual(tabs().map((t) => t.textContent), ['Overview', 'Necessary', 'Analytics', 'Marketing']);
    assert.equal(p.one('.masilia-consent-category__badge').textContent, 'Required');
    assert.equal(p.all('.masilia-consent-toggle input')[0].disabled, true, 'a required category cannot be switched off');

    await p.key(p.one('.masilia-consent-modal [role=tablist]'), 'ArrowRight');
    await p.key(p.one('.masilia-consent-modal [role=tablist]'), 'ArrowRight');
    assert.equal(p.one('.masilia-consent-modal [role=tab][aria-selected=true]').textContent, 'Analytics');
    assert.deepEqual(p.all('.masilia-consent-details__table tbody tr').map((tr) => tr.children[0].textContent), ['_ga', '_ga_*']);
    assert.deepEqual([...p.all('.masilia-consent-details__table th')].map((th) => th.textContent), ['Name', 'Provider', 'Purpose', 'Expiry']);

    await p.key(p.one('.masilia-consent-modal'), 'Escape');
    assert.equal(p.one('.masilia-consent-modal'), null);
    assert.ok(p.one('.masilia-consent-banner'));
});

test('accepting releases the held scripts and frames without a reload, sets the cookie and sends the proof', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    let event = null;
    p.window.addEventListener('masilia:consent', (e) => { event = e.detail; });

    await p.click(p.one('.masilia-consent-banner [data-action=accept]'));

    assert.equal(p.one('.masilia-consent-banner'), null);
    assert.equal(p.live(), 1, 'the script of Google is released');
    assert.equal(p.window.ga4ran, true);
    assert.equal(p.one('iframe').getAttribute('src'), 'https://www.youtube.com/embed/x');
    assert.equal(p.one('.masilia-consent-hold'), null);
    assert.match(p.window.document.cookie, /masilia_consent=/);
    assert.deepEqual(JSON.parse(JSON.stringify(event.choices)), { necessary: true, analytics: true, marketing: true });
    assert.equal(p.window.masiliaConsent.has('analytics'), true);
    assert.equal(p.logs.length, 1);
    assert.equal(p.logs[0].to, '/masilia/consent/log');
    assert.equal(p.reloads.count, 0);
});

test('everything a layout holds back is released once its category is accepted: blocks, images, sources, styles', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    assert.equal(p.one('#pixel').getAttribute('src'), null, 'held: the browser loads nothing');
    assert.equal(p.one('#widget-box'), null, 'held: a template is not drawn');
    assert.ok(p.one('#widget'));

    await p.click(p.one('.masilia-consent-banner [data-action=accept]'));

    assert.equal(p.one('#pixel').getAttribute('src'), 'https://tracker.example.org/p.gif');
    assert.equal(p.one('#font').getAttribute('href'), 'https://fonts.example.org/f.css');
    assert.equal(p.one('#clip-source').getAttribute('src'), 'https://cdn.example.org/clip.mp4');
    assert.ok(p.one('#widget-box'), 'the held block is in the page');
    assert.equal(p.one('#widget'), null, 'and its template is gone');
    assert.equal(p.window.widgetRan, true, 'its script ran');
});

test('only the categories accepted release what they hold', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=customize]'));
    await p.click(p.all('.masilia-consent-toggle input')[1]); // analytics only
    await p.click(p.one('.masilia-consent-modal [data-action=save]'));

    assert.equal(p.live(), 1, 'analytics runs');
    assert.equal(p.one('#pixel').getAttribute('src'), null, 'marketing stays held');
    assert.ok(p.one('#widget'));
});

test('the page can listen to the choices from the moment the script runs, and ask to open the panel', async () => {
    const p = await page();
    const heard = [];
    const off = p.window.masiliaConsent.onChange((c) => heard.push(JSON.parse(JSON.stringify(c))));
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=accept]'));
    assert.deepEqual(heard, [{ necessary: true, analytics: true, marketing: true }]);

    const late = [];
    p.window.masiliaConsent.onChange((c) => late.push(c), { immediate: true });
    assert.equal(late.length, 1, 'a late listener is told at once');
    off();
    p.window.masiliaConsent.open();
    await p.wait();
    assert.ok(p.one('.masilia-consent-modal'), 'open() opens the panel');
});

test('withdrawing a category also removes the storage keys of its services', async () => {
    const withStorage = { ...config, services: [{ id: 'chat', category: 'analytics', cookies: [], storage: ['chat_*'] }] };
    const p = await page(withStorage);
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=accept]'));
    p.window.localStorage.setItem('chat_session', '1');
    p.window.localStorage.setItem('keep', '1');

    p.window.masiliaConsent.open();
    await p.wait();
    await p.click(p.all('.masilia-consent-toggle input')[1]);
    await p.click(p.one('.masilia-consent-modal [data-action=save]'));

    assert.equal(p.window.localStorage.getItem('chat_session'), null);
    assert.equal(p.window.localStorage.getItem('keep'), '1');
});

test('refusing keeps everything held, and a withdrawn category removes its cookies and reloads', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=reject]'));
    assert.equal(p.live(), 0);
    assert.equal(p.window.masiliaConsent.has('analytics'), false);

    // the visitor changes his mind, then takes it back
    p.window.masiliaConsent.open();
    await p.wait();
    await p.click(p.all('.masilia-consent-toggle input')[1]);
    await p.click(p.one('.masilia-consent-modal [data-action=save]'));
    assert.equal(p.live(), 1);
    p.window.document.cookie = '_ga=GA1.1; Path=/';

    p.window.masiliaConsent.open();
    await p.wait();
    await p.click(p.all('.masilia-consent-toggle input')[1]);
    await p.click(p.one('.masilia-consent-modal [data-action=save]'));

    assert.equal(/_ga=/.test(p.window.document.cookie), false, 'the cookie of the refused service is gone');
    assert.equal(p.reloads.count, 1, 'the page starts again without the script that ran');
    assert.equal(p.window.masiliaConsent.has('analytics'), false);
});

test('a visitor who already chose for this version is not asked again, and the choice is applied', async () => {
    const p = await open(config);
    dispose.push(p);
    // the cookie is there before the app starts: a second page of the same session
    const again = new JSDOM(PAGE, { url: 'https://mattcch.test/', runScripts: 'dangerously', pretendToBeVisual: true });
    again.window.document.cookie = `masilia_consent=${encodeURIComponent(JSON.stringify({ v: 2, c: { necessary: true, analytics: true, marketing: false }, t: 1 }))}; Path=/`;
    again.window.fetch = async () => ({ ok: true, status: 200, json: async () => config });
    const script = again.window.document.createElement('script');
    script.setAttribute('data-masilia-consent', '');
    script.setAttribute('data-api', '/masilia/consent/config');
    script.text = bundle;
    again.window.document.body.appendChild(script);
    await new Promise((r) => setTimeout(r, 300));

    assert.equal(again.window.document.querySelector('.masilia-consent-banner'), null);
    assert.equal(again.window.ga4ran, true, 'the accepted service runs from the start');
    assert.ok(again.window.document.querySelector('.masilia-consent-hold'), 'the refused frame is still held');
    again.window.close();
});

test('a new version of the policy asks again', async () => {
    const dom = new JSDOM(PAGE, { url: 'https://mattcch.test/', runScripts: 'dangerously', pretendToBeVisual: true });
    dom.window.document.cookie = `masilia_consent=${encodeURIComponent(JSON.stringify({ v: 1, c: { necessary: true, analytics: true }, t: 1 }))}; Path=/`;
    dom.window.fetch = async () => ({ ok: true, status: 200, json: async () => config });
    const script = dom.window.document.createElement('script');
    script.setAttribute('data-masilia-consent', '');
    script.setAttribute('data-api', '/masilia/consent/config');
    script.text = bundle;
    dom.window.document.body.appendChild(script);
    await new Promise((r) => setTimeout(r, 300));

    assert.ok(dom.window.document.querySelector('.masilia-consent-banner'));
    assert.equal(dom.window.ga4ran, undefined, 'what was accepted for version 1 is not applied to version 2');
    dom.window.close();
});

test('a preview stores nothing, sends nothing and ignores the cookie', async () => {
    const p = await page({ ...config, preview: true });
    await p.until(() => p.one('.masilia-consent-banner'));
    await p.click(p.one('.masilia-consent-banner [data-action=accept]'));

    assert.equal(p.window.document.cookie, '');
    assert.equal(p.logs.length, 0);
    assert.equal(p.live(), 0, 'nothing is released in a preview');
});

test('right to left: the texts come in Arabic and the tab arrows are reversed', async () => {
    const p = await page({ ...config, language: 'ar', dir: 'rtl', texts: { ...config.texts, title: 'خصوصيتك تهمنا' } });
    await p.until(() => p.one('.masilia-consent-banner'));
    assert.equal(p.one('.masilia-consent-scope').getAttribute('dir'), 'rtl');
    await p.click(p.one('.masilia-consent-banner [data-action=customize]'));
    await p.key(p.one('.masilia-consent-modal [role=tablist]'), 'ArrowLeft');

    assert.equal(p.one('.masilia-consent-modal [role=tab][aria-selected=true]').textContent, 'Necessary', 'next is the left arrow');
});

test('refusing is drawn like accepting (equal), unless the policy makes accepting the main button', async () => {
    const equal = await page();
    await equal.until(() => equal.one('.masilia-consent-banner'));
    assert.ok(equal.one('.masilia-consent-banner__button--primary + *, .masilia-consent-banner__button--primary'), 'there is a main button');
    assert.equal(equal.all('.masilia-consent-banner__button--primary').length, 2, 'reject and accept are both main buttons');
    assert.equal(equal.all('.masilia-consent-banner__button--secondary').length, 0);

    const lead = await page({ ...config, style: { ...config.style, emphasis: 'accept' } });
    await lead.until(() => lead.one('.masilia-consent-banner'));
    assert.equal(lead.all('.masilia-consent-banner__button--primary').length, 1);
    assert.equal(lead.all('.masilia-consent-banner__button--secondary').length, 1);
});

test('the link to the policy is in the banner and in the panel, and only when there is an address', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    assert.equal(p.one('.masilia-consent-banner__link').getAttribute('href'), '/privacy');
    assert.equal(p.one('.masilia-consent-banner__link').textContent, 'Cookie policy');
    await p.click(p.one('.masilia-consent-banner [data-action=customize]'));
    assert.equal(p.all('.masilia-consent-modal .masilia-consent-banner__link').length, 1);

    const none = await page({ ...config, texts: { ...config.texts, policy_url: '' } });
    await none.until(() => none.one('.masilia-consent-banner'));
    assert.equal(none.one('.masilia-consent-banner__link'), null);
});

test('once the visitor has chosen, a small button reopens the panel; the policy can switch it off; a preview has none', async () => {
    const p = await page();
    await p.until(() => p.one('.masilia-consent-banner'));
    assert.equal(p.one('.masilia-consent-reopen'), null, 'not while the banner is there');
    await p.click(p.one('.masilia-consent-banner [data-action=reject]'));

    assert.ok(p.one('.masilia-consent-reopen'), 'the button is there after the choice');
    assert.equal(p.one('.masilia-consent-reopen').getAttribute('aria-label'), 'Manage cookies');
    await p.click(p.one('.masilia-consent-reopen'));
    assert.ok(p.one('.masilia-consent-modal'), 'it opens the panel');
    assert.equal(p.one('.masilia-consent-reopen'), null, 'and gives way to it');

    const off = await page({ ...config, style: { ...config.style, reopen: 'none' } });
    await off.until(() => off.one('.masilia-consent-banner'));
    await off.click(off.one('.masilia-consent-banner [data-action=accept]'));
    assert.equal(off.one('.masilia-consent-reopen'), null);

    const preview = await page({ ...config, preview: true });
    await preview.until(() => preview.one('.masilia-consent-banner'));
    await preview.click(preview.one('.masilia-consent-banner [data-action=accept]'));
    assert.equal(preview.one('.masilia-consent-reopen'), null);
});
