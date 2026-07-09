import assert from 'node:assert/strict';
import test from 'node:test';

import {
    filterCookbookRecipes,
    filterCookbooks,
    filterRecipes,
} from './library-filters.ts';

test('filterRecipes matches search text across recipe fields and cookbook names', () => {
    const recipes = [
        {
            id: 1,
            title: 'Tomato Pasta',
            description: 'Fast weekday dinner',
            servings: 4,
            prep_minutes: 10,
            cook_minutes: 15,
            status: 'published',
            visibility: 'private',
            published_at: '2026-04-01T10:00:00Z',
            ingredients_count: 6,
            steps_count: 4,
            primary_image: null,
            cookbooks: [{ id: 10, name: 'Weeknight' }],
            updated_at: '2026-04-02T10:00:00Z',
        },
        {
            id: 2,
            title: 'Braised Beef',
            description: 'Long weekend project',
            servings: 6,
            prep_minutes: 30,
            cook_minutes: 180,
            status: 'draft',
            visibility: 'public',
            published_at: null,
            ingredients_count: 8,
            steps_count: 5,
            primary_image: null,
            cookbooks: [{ id: 11, name: 'Projects' }],
            updated_at: '2026-04-03T10:00:00Z',
        },
    ];

    assert.deepEqual(
        filterRecipes(recipes, {
            query: 'weeknight',
            status: 'all',
            visibility: 'all',
            sort: 'recent',
        }).map((recipe) => recipe.id),
        [1],
    );

    assert.deepEqual(
        filterRecipes(recipes, {
            query: '',
            status: 'draft',
            visibility: 'public',
            sort: 'recent',
        }).map((recipe) => recipe.id),
        [2],
    );
});

test('filterRecipes respects alphabetical sorting', () => {
    const recipes = [
        {
            id: 1,
            title: 'Ziti Bake',
            description: null,
            servings: null,
            prep_minutes: null,
            cook_minutes: null,
            status: 'draft',
            visibility: 'private',
            published_at: null,
            ingredients_count: 0,
            steps_count: 0,
            primary_image: null,
            cookbooks: [],
            updated_at: '2026-04-03T10:00:00Z',
        },
        {
            id: 2,
            title: 'Apple Tart',
            description: null,
            servings: null,
            prep_minutes: null,
            cook_minutes: null,
            status: 'draft',
            visibility: 'private',
            published_at: null,
            ingredients_count: 0,
            steps_count: 0,
            primary_image: null,
            cookbooks: [],
            updated_at: '2026-04-01T10:00:00Z',
        },
    ];

    assert.deepEqual(
        filterRecipes(recipes, {
            query: '',
            status: 'all',
            visibility: 'all',
            sort: 'title',
        }).map((recipe) => recipe.title),
        ['Apple Tart', 'Ziti Bake'],
    );
});

test('filterCookbooks filters by name and sorts by most recent by default', () => {
    const cookbooks = [
        {
            id: 1,
            name: 'Weeknight',
            recipes_count: 3,
            updated_at: '2026-04-01T10:00:00Z',
        },
        {
            id: 2,
            name: 'Dinner Party',
            recipes_count: 6,
            updated_at: '2026-04-04T10:00:00Z',
        },
    ];

    assert.deepEqual(
        filterCookbooks(cookbooks, {
            query: 'dinner',
            sort: 'recent',
        }).map((cookbook) => cookbook.id),
        [2],
    );
});

test('filterCookbookRecipes narrows recipes inside a cookbook', () => {
    const recipes = [
        {
            id: 1,
            title: 'Lemon Pasta',
            description: 'Bright and quick',
            status: 'published',
            visibility: 'private',
            ingredients_count: 5,
            steps_count: 4,
            updated_at: '2026-04-01T10:00:00Z',
        },
        {
            id: 2,
            title: 'Roast Chicken',
            description: 'Sunday lunch',
            status: 'draft',
            visibility: 'private',
            ingredients_count: 7,
            steps_count: 6,
            updated_at: '2026-04-02T10:00:00Z',
        },
    ];

    assert.deepEqual(
        filterCookbookRecipes(recipes, {
            query: '',
            status: 'published',
            sort: 'recent',
        }).map((recipe) => recipe.id),
        [1],
    );
});
