import assert from 'node:assert/strict';
import test from 'node:test';

import {
    DEFAULT_QA_LIFECYCLE_TRACKING_CODE,
    requireQaLifecycleTrackingCode,
} from './fixture-pin.mjs';

test('lifecycle fixture pin defaults to one deterministic seeded booking', () => {
    assert.equal(DEFAULT_QA_LIFECYCLE_TRACKING_CODE, 'TDP-QA01-0001');
    assert.equal(
        requireQaLifecycleTrackingCode(DEFAULT_QA_LIFECYCLE_TRACKING_CODE),
        'TDP-QA01-0001',
    );
});

test('lifecycle fixture pin fails clearly when no booking is pinned', () => {
    assert.throws(
        () => requireQaLifecycleTrackingCode(undefined),
        /E2E_QA_TRACKING_CODE is required/i,
    );
});

test('lifecycle fixture pin rejects a tracking code outside the QA namespace', () => {
    assert.throws(
        () => requireQaLifecycleTrackingCode('TDP-2026-0001'),
        /TDP-QA/i,
    );
});
