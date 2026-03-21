import assert from 'node:assert/strict';
import test from 'node:test';

import {
    clampServings,
    formatScaledAmount,
    scaleIngredientAmount,
} from './recipe-servings.ts';

test('scaleIngredientAmount scales supported numeric formats', () => {
    assert.equal(scaleIngredientAmount('1', 2), '2');
    assert.equal(scaleIngredientAmount('1.5', 2), '3');
    assert.equal(scaleIngredientAmount('1/2', 2), '1');
    assert.equal(scaleIngredientAmount('500', 0.5), '250');
});

test('scaleIngredientAmount leaves unsupported text unchanged', () => {
    assert.equal(scaleIngredientAmount('about 1', 2), 'about 1');
    assert.equal(scaleIngredientAmount('1 x 400g can', 2), '1 x 400g can');
});

test('formatScaledAmount trims trailing zeroes', () => {
    assert.equal(formatScaledAmount(1), '1');
    assert.equal(formatScaledAmount(2.5), '2.5');
    assert.equal(formatScaledAmount(0.125), '0.125');
});

test('clampServings keeps values within the supported range', () => {
    assert.equal(clampServings(0), 1);
    assert.equal(clampServings(42), 42);
    assert.equal(clampServings(120), 99);
});
