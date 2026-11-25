import assert from 'node:assert/strict';
import { test } from 'node:test';

import { consentModeFor, cookiesToRemove, matchesPattern } from '../../src/bundle/Resources/public/front/state/matching';

const services = [
    { id: 'ga4', category: 'analytics', cookies: ['_ga', '_ga_*'] },
    { id: 'youtube', category: 'marketing', cookies: ['YSC'] },
];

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

test('google consent mode follows the categories', () => {
    const mode = consentModeFor({ analytics: true, marketing: false });
    assert.equal(mode.analytics_storage, 'granted');
    assert.equal(mode.ad_storage, 'denied');
    assert.equal(mode.ad_user_data, 'denied');
    assert.equal(mode.security_storage, 'granted');
});
