import assert from 'node:assert/strict';
import test from 'node:test';

import {
    findStepIngredients,
    findStepTimers,
    formatClock,
    formatDuration,
} from './recipe-steps.ts';

test('findStepTimers reads minutes, hours and seconds', () => {
    assert.deepEqual(findStepTimers('Simmer for 20 minutes, until creamy.'), [
        { label: '20 minutes', seconds: 1200 },
    ]);
    assert.deepEqual(findStepTimers('Roast 1.5 hours'), [
        { label: '1.5 hours', seconds: 5400 },
    ]);
    assert.deepEqual(findStepTimers('Rest 30 secs, then 2 min more'), [
        { label: '30 secs', seconds: 30 },
        { label: '2 min', seconds: 120 },
    ]);
});

test('findStepTimers uses the lower bound of a range', () => {
    assert.deepEqual(findStepTimers('Cook 5–7 minutes'), [
        { label: '5–7 minutes', seconds: 300 },
    ]);
    assert.deepEqual(findStepTimers('Bake 25 to 30 mins'), [
        { label: '25 to 30 mins', seconds: 1500 },
    ]);
});

test('findStepTimers ignores numbers that are not durations', () => {
    assert.deepEqual(findStepTimers('Add 2 tbsp oil and 3 cloves garlic'), []);
    assert.deepEqual(findStepTimers('Heat to 200 degrees'), []);
});

test('findStepIngredients matches on meaningful words and plurals', () => {
    const ingredients = [
        { name: 'cherry tomatoes' },
        { name: 'olive oil' },
        { name: 'garlic' },
        { name: 'white beans' },
        { name: 'basil leaves' },
    ];

    const used = findStepIngredients(
        'Add the remaining oil, the tomato and a little basil.',
        ingredients,
    ).map((ingredient) => ingredient.name);

    assert.deepEqual(used, ['cherry tomatoes', 'olive oil', 'basil leaves']);
});

test('findStepIngredients does not link on descriptors alone', () => {
    const ingredients = [{ name: 'white beans' }, { name: 'fresh parsley' }];

    assert.deepEqual(
        findStepIngredients(
            'Pour in the white wine, fresh from the fridge.',
            ingredients,
        ),
        [],
    );
});

test('formatDuration and formatClock read naturally', () => {
    assert.equal(formatDuration(45), '45 sec');
    assert.equal(formatDuration(360), '6 min');
    assert.equal(formatDuration(90), '1 min 30 sec');
    assert.equal(formatDuration(4500), '1 h 15 min');
    assert.equal(formatClock(245), '4:05');
    assert.equal(formatClock(3729), '1:02:09');
    assert.equal(formatClock(-3), '0:00');
});
