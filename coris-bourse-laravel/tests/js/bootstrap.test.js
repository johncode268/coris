import assert from 'node:assert/strict';
import test from 'node:test';
import { syncCsrfToken } from '../../resources/js/bootstrap.js';

test('syncs the current Inertia CSRF token to the meta tag', () => {
    const originalDocument = globalThis.document;
    let value = 'stale-token';
    globalThis.document = {
        querySelector(selector) {
            assert.equal(selector, 'meta[name="csrf-token"]');

            return {
                setAttribute(name, nextValue) {
                    assert.equal(name, 'content');
                    value = nextValue;
                },
            };
        },
    };

    try {
        syncCsrfToken('fresh-token');
        assert.equal(value, 'fresh-token');
    } finally {
        if (typeof originalDocument === 'undefined') {
            delete globalThis.document;
        } else {
            globalThis.document = originalDocument;
        }
    }
});

test('ignores a missing meta tag and empty tokens', () => {
    const originalDocument = globalThis.document;
    globalThis.document = { querySelector: () => null };

    try {
        assert.doesNotThrow(() => syncCsrfToken('fresh-token'));
        assert.doesNotThrow(() => syncCsrfToken(''));
    } finally {
        if (typeof originalDocument === 'undefined') {
            delete globalThis.document;
        } else {
            globalThis.document = originalDocument;
        }
    }
});
