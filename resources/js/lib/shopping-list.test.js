import assert from 'node:assert/strict';
import test from 'node:test';

import {
    aisleFor,
    buildShoppingList,
    splitOffStaples,
} from './shopping-list.ts';

let nextId = 1;
const row = (name, amount = null, unit = null, extra = {}) => ({
    id: nextId++,
    recipe: null,
    servings: null,
    scale: 1,
    amount,
    unit,
    name,
    is_checked: false,
    keep_staple: false,
    ...extra,
});

const gnocchi = { id: 1, title: 'Crispy gnocchi' };
const stew = { id: 2, title: 'Leek & bean stew' };

test('aisleFor reads the words that matter', () => {
    assert.equal(aisleFor('Cherry tomatoes'), 'Produce');
    assert.equal(aisleFor('chilli flakes'), 'Cupboard');
    assert.equal(aisleFor('chicken stock'), 'Cupboard');
    assert.equal(aisleFor('ball of burrata'), 'Dairy & eggs');
    assert.equal(aisleFor('black pepper'), 'Cupboard');
    assert.equal(aisleFor('tins white beans'), 'Cupboard');
    assert.equal(aisleFor('frozen peas'), 'Frozen');
    assert.equal(aisleFor('kitchen foil'), 'Other');
});

test('buildShoppingList merges the same ingredient and adds up matching units', () => {
    const [produce] = buildShoppingList([
        row('Garlic', '3', 'cloves', { recipe: gnocchi }),
        row('garlic', '2', 'clove', { recipe: stew, scale: 2 }),
        row('garlic', null, null, { recipe: stew }),
    ]);

    assert.equal(produce.name, 'Produce');
    assert.equal(produce.lines.length, 1);
    assert.equal(produce.lines[0].quantity, '7 cloves');
    assert.deepEqual(produce.lines[0].ids.length, 3);
    assert.deepEqual(produce.lines[0].sources, [
        'Crispy gnocchi',
        'Leek & bean stew',
    ]);
});

test('buildShoppingList keeps different units side by side and scales fractions', () => {
    const [cupboard] = buildShoppingList([
        row('olive oil', '1/2', 'cup', { scale: 3 }),
        row('Olive oil', '2', 'tbsp'),
        row('olive oil', 'a splash'),
    ]);

    assert.equal(cupboard.lines[0].quantity, '1½ cup + 2 tbsp + a splash');
});

test('buildShoppingList orders aisles and only ticks a line when every row is ticked', () => {
    const aisles = buildShoppingList([
        row('parmesan', '30', 'g', { is_checked: true }),
        row('Parmesan', '40', 'g'),
        row('lemon', '1', null, { is_checked: true }),
    ]);

    assert.deepEqual(
        aisles.map((aisle) => aisle.name),
        ['Produce', 'Dairy & eggs'],
    );
    assert.equal(aisles[1].lines[0].quantity, '70 g');
    assert.equal(aisles[1].lines[0].isChecked, false);
    assert.equal(aisles[0].lines[0].isChecked, true);
});

test('splitOffStaples leaves off recipe rows for staples, unless kept or typed in', () => {
    const seaSalt = row('Sea salt', null, null, { recipe: gnocchi });
    const oil = row('extra virgin olive oils', '2', 'tbsp', { recipe: stew });
    const keptOil = row('olive oil', '1', 'tbsp', {
        recipe: gnocchi,
        keep_staple: true,
    });
    const typedSalt = row('salt');
    const lemon = row('lemon', '1', null, { recipe: stew });

    const { kept, skipped } = splitOffStaples(
        [seaSalt, oil, keptOil, typedSalt, lemon],
        ['salt', 'Olive oil', ' '],
    );

    assert.deepEqual(skipped, [seaSalt, oil]);
    assert.deepEqual(kept, [keptOil, typedSalt, lemon]);
});
