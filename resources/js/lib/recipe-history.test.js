import assert from 'node:assert/strict';
import test from 'node:test';

import { formatCookedAt, ordinal } from './recipe-history.ts';

test('ordinal handles the teens', () => {
    assert.deepEqual(
        [1, 2, 3, 4, 11, 12, 13, 21, 22, 23, 101, 111].map(ordinal),
        [
            '1st',
            '2nd',
            '3rd',
            '4th',
            '11th',
            '12th',
            '13th',
            '21st',
            '22nd',
            '23rd',
            '101st',
            '111th',
        ],
    );
});

test('formatCookedAt reads like speech', () => {
    const now = new Date(2026, 10, 15, 9, 0); // Sunday 15 Nov 2026, morning

    assert.equal(formatCookedAt(new Date(2026, 10, 15, 7, 30), now), 'today');
    assert.equal(
        formatCookedAt(new Date(2026, 10, 14, 22, 0), now),
        'yesterday',
    );
    assert.equal(
        formatCookedAt(new Date(2026, 10, 10, 19, 0), now),
        'on Tuesday',
    );
    assert.equal(formatCookedAt(new Date(2026, 2, 3, 19, 0), now), 'on 3 Mar');
    assert.equal(
        formatCookedAt(new Date(2025, 2, 3, 19, 0), now),
        'on 3 Mar 2025',
    );
});
