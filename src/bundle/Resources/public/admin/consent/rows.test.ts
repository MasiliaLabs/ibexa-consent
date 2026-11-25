import assert from 'node:assert/strict';
import { test } from 'node:test';

import { matches, normalize, rowStatus, ROW_STATUSES, sortRows } from './rows';
import type { SiteRow } from './types';

function row(overrides: Partial<SiteRow> & { identifier: string }): SiteRow {
    return {
        name: overrides.identifier,
        siteStatus: 'active',
        hosts: [{ host: `${overrides.identifier}.org`, url: `https://${overrides.identifier}.org/`, language: 'en' }],
        hasFront: true,
        languages: ['en'],
        policy: { exists: true, status: 'published', version: 3 },
        published: { version: 3, at: '2026-11-25T10:00:00+00:00', hasChanges: false },
        services: 1,
        categories: 4,
        cookies: 0,
        canManage: true,
        editUrl: `/consent/${overrides.identifier}`,
        ...overrides,
    };
}

const none = row({ identifier: 'regain', name: 'Regain', hasFront: false, hosts: [], policy: { exists: false, status: null, version: null }, published: null, services: 0, categories: 0 });
const draft = row({ identifier: 'lab', name: 'Lab', policy: { exists: true, status: 'draft', version: 1 }, published: null });
const live = row({ identifier: 'fossil_exit_group', name: 'Fossil Exit', hosts: [{ host: 'fuelexit.org', url: 'https://fuelexit.org/en', language: 'en' }] });
const changed = row({ identifier: 'mattcch_group', name: 'Mattcch', published: { version: 5, at: '2026-11-25T10:00:00+00:00', hasChanges: true } });
const rows = [changed, none, live, draft];

test('a policy is missing, a draft, live, or live with changes not published', () => {
    assert.deepEqual([none, draft, live, changed].map(rowStatus), ['none', 'draft', 'published', 'changes']);
    assert.deepEqual([...ROW_STATUSES], ['none', 'draft', 'published', 'changes']);
});

test('no search and no status keeps every row', () => {
    assert.deepEqual(matches(rows, '', ''), rows);
    assert.deepEqual(matches(rows, '   ', ''), rows);
});

test('the search looks at the name, the identifier and the addresses, without case or accents', () => {
    assert.deepEqual(matches(rows, 'FOSSIL', '').map((r) => r.identifier), ['fossil_exit_group'], 'the name, any case');
    assert.deepEqual(matches(rows, 'mattcch_gr', '').map((r) => r.identifier), ['mattcch_group'], 'the identifier');
    assert.deepEqual(matches(rows, 'fuelexit', '').map((r) => r.identifier), ['fossil_exit_group'], 'a host');
    assert.deepEqual(matches(rows, 'org/en', '').map((r) => r.identifier), ['fossil_exit_group'], 'an address');
    assert.deepEqual(matches([row({ identifier: 'ecole', name: 'École' })], 'ecole', '').length, 1, 'accents are ignored');
    assert.deepEqual(matches(rows, 'zzz', ''), []);
});

test('the status filter keeps one status', () => {
    assert.deepEqual(matches(rows, '', 'none').map((r) => r.identifier), ['regain']);
    assert.deepEqual(matches(rows, '', 'draft').map((r) => r.identifier), ['lab']);
    assert.deepEqual(matches(rows, '', 'published').map((r) => r.identifier), ['fossil_exit_group']);
    assert.deepEqual(matches(rows, '', 'changes').map((r) => r.identifier), ['mattcch_group']);
});

test('the search and the status filter both apply', () => {
    assert.deepEqual(matches(rows, 'mattcch', 'changes').map((r) => r.identifier), ['mattcch_group']);
    assert.deepEqual(matches(rows, 'mattcch', 'draft'), []);
});

test('a site without a front is found by its name, and has no address to search', () => {
    assert.deepEqual(matches(rows, 'regain', '').map((r) => r.identifier), ['regain']);
    assert.equal(none.hasFront, false);
});

test('the rows are sorted by name, and the order is steady', () => {
    assert.deepEqual(sortRows(rows).map((r) => r.name), ['Fossil Exit', 'Lab', 'Mattcch', 'Regain']);
    const twins = [row({ identifier: 'b_group', name: 'Same' }), row({ identifier: 'a_group', name: 'Same' })];
    assert.deepEqual(sortRows(twins).map((r) => r.identifier), ['a_group', 'b_group']);
    const before = [...rows];
    sortRows(rows);
    assert.deepEqual(rows, before, 'the list given is not changed');
});

test('normalize removes accents and case', () => {
    assert.equal(normalize('  Éléphant '), 'elephant');
});
