import assert from 'node:assert/strict';
import test from 'node:test';

import { findStepSplit, findVagueAmount } from './recipe-review.ts';

test('findVagueAmount offers real measures for rough amounts', () => {
    assert.deepEqual(findVagueAmount({ amount: '1', unit: 'glug' }), {
        written: 'a glug',
        options: [
            { amount: '1', unit: 'tbsp' },
            { amount: '2', unit: 'tbsp' },
        ],
    });
    assert.deepEqual(findVagueAmount({ amount: '2', unit: 'handfuls' }), {
        written: '2 handfuls',
        options: [
            { amount: '50', unit: 'g' },
            { amount: '100', unit: 'g' },
        ],
    });
});

test('findVagueAmount leaves measurable amounts alone', () => {
    assert.equal(findVagueAmount({ amount: '2', unit: 'tbsp' }), null);
    assert.equal(findVagueAmount({ amount: '1', unit: 'pinch' }), null);
    assert.equal(findVagueAmount({ amount: '', unit: '' }), null);
});

test('findStepSplit finds where a second action starts', () => {
    assert.deepEqual(
        findStepSplit(
            'Add a glug of olive oil, the garlic and fennel seeds and cook for 2 min. Tip in the beans with their liquid and the stock, and simmer for 20 min until creamy.',
        ),
        [
            'Add a glug of olive oil, the garlic and fennel seeds and cook for 2 min.',
            'Tip in the beans with their liquid and the stock, and simmer for 20 min until creamy.',
        ],
    );
});

test('findStepSplit keeps a step that reads as one', () => {
    assert.equal(
        findStepSplit('Stir the leeks back in with the lemon. Season well.'),
        null,
    );
    assert.equal(
        findStepSplit(
            'Cook the onions slowly for 20 minutes until soft and sweet. They should be deep golden, not burnt at the edges.',
        ),
        null,
    );
});
