import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { before, test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { build } from 'esbuild';
import { JSDOM } from 'jsdom';

// The components of the banner and of the panel as the preview of the admin draws them: every text goes through `renderText`, and
// without it a visitor gets the texts as they are.

const front = fileURLToPath(new URL('../../src/bundle/Resources/public/front/', import.meta.url));
const config = JSON.parse(readFileSync(new URL('./fixtures/config.json', import.meta.url), 'utf8'));
let bundle = '';

before(async () => {
    const result = await build({
        stdin: {
            resolveDir: front,
            loader: 'tsx',
            contents: `
                import { render } from 'preact';
                import { ConsentBanner } from './components/ConsentBanner';
                import { PreferencesModal } from './components/PreferencesModal';
                window.draw = (what, config, wrap) => {
                    const root = document.getElementById('root');
                    const renderText = wrap ? (slot, value) => <span data-slot={slot.kind === 'text' ? 'text:' + slot.key : 'category:' + slot.id + ':' + slot.key}>{value}</span> : undefined;
                    render(what === 'banner'
                        ? <ConsentBanner texts={config.texts} position="bottom" layout="card" emphasis="equal" onAccept={() => {}} onReject={() => {}} onCustomize={() => {}} renderText={renderText} />
                        : <PreferencesModal config={config} choices={null} onClose={() => {}} onSave={() => {}} renderText={renderText} preview />, root);
                };
            `,
        },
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

/** The page after drawing `what`; the effects of Preact are flushed by a tick. */
async function draw(what, wrap) {
    const dom = new JSDOM('<!doctype html><body><div id="root"></div></body>', { runScripts: 'outside-only', pretendToBeVisual: true });
    dom.window.eval(bundle);
    dom.window.draw(what, config, wrap);
    await new Promise((resolve) => dom.window.setTimeout(resolve, 20));

    return dom.window.document;
}

const slots = (document) => Object.fromEntries([...document.querySelectorAll('[data-slot]')].map((e) => [e.dataset.slot, e.textContent]));

test('without a renderer the banner shows its texts as they are, with nothing around them', async () => {
    const document = await draw('banner', false);

    assert.equal(document.querySelectorAll('[data-slot]').length, 0);
    assert.equal(document.querySelector('.masilia-consent-banner__title').textContent, 'We value your privacy');
    assert.equal(document.querySelector('[data-action=accept]').textContent, 'Accept all');
    assert.equal(document.querySelector('.masilia-consent-banner__link').textContent, 'Cookie policy');
});

test('with a renderer, each text of the banner is drawn once, by its slot', async () => {
    const document = await draw('banner', true);

    assert.deepEqual(slots(document), {
        'text:title': 'We value your privacy',
        'text:text': 'We use cookies to make this site work.',
        'text:policy_label': 'Cookie policy',
        'text:reject': 'Reject all',
        'text:customize': 'Customize',
        'text:accept': 'Accept all',
    });
});

test('the overview of the panel draws its texts and those of the categories by slot', async () => {
    const document = await draw('panel', true);
    const found = slots(document);

    for (const [slot, value] of Object.entries({
        'text:manage': 'Manage cookies',
        'text:intro': 'Choose the categories you allow.',
        'text:policy_label': 'Cookie policy',
        'text:overview': 'Overview',
        'text:required': 'Required',
        'text:reject': 'Reject all',
        'text:accept': 'Accept all',
        'text:save': 'Save my choices',
        'category:necessary:description': 'Needed for the site to work.',
        'category:analytics:description': 'Helps us understand the use of the site.',
    })) {
        assert.equal(found[slot], value, slot);
    }
    assert.ok('category:analytics:name' in found, 'the name of a category is a slot (its tab and its title)');
});

test('the tab of a category draws the table of its cookies by slot', async () => {
    const document = await draw('panel', true);
    [...document.querySelectorAll('[role=tab]')].find((tab) => tab.textContent === 'Analytics').click();
    await new Promise((resolve) => document.defaultView.setTimeout(resolve, 20));
    const found = slots(document);

    assert.equal(found['text:cookies_used'], 'Cookies used');
    assert.deepEqual([found['text:col_name'], found['text:col_provider'], found['text:col_purpose'], found['text:col_expiry']], ['Name', 'Provider', 'Purpose', 'Expiry']);
    assert.equal(document.querySelectorAll('tbody tr').length, 2);
});

test('a preview does not take the focus nor close on Escape', async () => {
    const document = await draw('panel', false);
    document.dispatchEvent(new document.defaultView.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

    assert.notEqual(document.activeElement?.className, 'masilia-consent-modal__close', 'the focus is not moved into the panel');
    assert.ok(document.querySelector('.masilia-consent-modal'), 'the panel is still there');
});
