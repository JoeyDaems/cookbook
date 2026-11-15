import assert from 'node:assert/strict';
import test from 'node:test';

import {
    composeIngredientLine,
    parseIngredientLine,
    splitPastedList,
} from './ingredient-line.ts';

const parts = (amount, unit, name, notes = '') => ({
    amount,
    unit,
    name,
    notes,
});

test('parseIngredientLine splits amount, unit, name and notes', () => {
    assert.deepEqual(
        parseIngredientLine('1 handful basil leaves, torn'),
        parts('1', 'handful', 'basil leaves', 'torn'),
    );
    assert.deepEqual(
        parseIngredientLine('2 cups of flour'),
        parts('2', 'cups', 'flour'),
    );
    assert.deepEqual(
        parseIngredientLine('3 cloves garlic, thinly sliced'),
        parts('3', 'cloves', 'garlic', 'thinly sliced'),
    );
});

test('parseIngredientLine understands fractions, ranges and glued units', () => {
    assert.deepEqual(
        parseIngredientLine('1½ tbsp olive oil'),
        parts('1 1/2', 'tbsp', 'olive oil'),
    );
    assert.deepEqual(
        parseIngredientLine('½ tsp salt'),
        parts('1/2', 'tsp', 'salt'),
    );
    assert.deepEqual(
        parseIngredientLine('1/2 cup parmesan'),
        parts('1/2', 'cup', 'parmesan'),
    );
    assert.deepEqual(
        parseIngredientLine('2-3 large eggs'),
        parts('2-3', '', 'large eggs'),
    );
    assert.deepEqual(
        parseIngredientLine('500g gnocchi'),
        parts('500', 'g', 'gnocchi'),
    );
});

test('parseIngredientLine keeps unknown words in the name', () => {
    assert.deepEqual(
        parseIngredientLine('salt, to taste'),
        parts('', '', 'salt', 'to taste'),
    );
    assert.deepEqual(parseIngredientLine('a lemon'), parts('', '', 'a lemon'));
    assert.deepEqual(
        parseIngredientLine('a pinch of chilli'),
        parts('1', 'pinch', 'chilli'),
    );
    assert.deepEqual(
        parseIngredientLine('2 shallots'),
        parts('2', '', 'shallots'),
    );
});

test('composeIngredientLine round-trips through the parser', () => {
    const stored = parts('1/2', 'cup', 'Parmesan', 'Finely grated.');
    const line = composeIngredientLine(stored);

    assert.equal(line, '1/2 cup Parmesan, Finely grated.');
    assert.deepEqual(parseIngredientLine(line), stored);
});

test('splitPastedList strips bullets, numbering and blank lines', () => {
    assert.deepEqual(
        splitPastedList(
            '- 2 eggs\n•  1 cup milk\n\n1. Whisk\n2) Fry\nStep 3: Serve',
        ),
        ['2 eggs', '1 cup milk', 'Whisk', 'Fry', 'Serve'],
    );
    assert.deepEqual(splitPastedList('1.5 cups flour'), ['1.5 cups flour']);
});
