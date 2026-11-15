import {
    formatAmountForDisplay,
    formatScaledAmount,
    parseIngredientAmount,
    scaleIngredientAmount,
} from './recipe-servings.ts';

/** A stored row, as the shopping list page receives it. */
export type ShoppingListRow = {
    id: number;
    recipe: { id: number; title: string } | null;
    servings: number | null;
    scale: number;
    amount: string | null;
    unit: string | null;
    name: string;
    is_checked: boolean;
    /** Shown even though it matches a staple ("Add them anyway"). */
    keep_staple: boolean;
};

/** What the list shows: rows for the same thing merged into one line. */
export type ShoppingListLine = {
    key: string;
    ids: number[];
    name: string;
    quantity: string;
    sources: string[];
    isChecked: boolean;
};

export type ShoppingListAisle = { name: string; lines: ShoppingListLine[] };

/**
 * Aisle keywords, checked in order. A line goes in the first aisle with a matching
 * word, so "chicken stock" is Cupboard (via "stock") before Meat & fish,
 * and "chilli flakes" is Cupboard before Produce.
 */
const AISLES: Array<[string, string[]]> = [
    ['Frozen', ['frozen']],
    ['Cupboard', ['dried', 'ground', 'powder', 'flake', 'tinned', 'canned', 'tin', 'can', 'jar', 'stock', 'broth', 'sauce', 'paste', 'oil', 'vinegar', 'black']],
    ['Meat & fish', ['chicken', 'beef', 'pork', 'lamb', 'bacon', 'pancetta', 'sausage', 'mince', 'chorizo', 'ham', 'fish', 'salmon', 'tuna', 'cod', 'prawn', 'shrimp', 'mussel']],
    ['Dairy & eggs', ['milk', 'butter', 'cream', 'cheese', 'parmesan', 'mozzarella', 'burrata', 'feta', 'ricotta', 'halloumi', 'cheddar', 'yogurt', 'yoghurt', 'egg', 'crème', 'creme']],
    ['Bakery', ['bread', 'baguette', 'loaf', 'tortilla', 'pitta', 'pita', 'bun', 'brioche', 'naan', 'sourdough']],
    ['Produce', ['onion', 'garlic', 'shallot', 'leek', 'tomato', 'potato', 'carrot', 'celery', 'pepper', 'chilli', 'chili', 'lemon', 'lime', 'orange', 'apple', 'banana', 'berry', 'basil', 'parsley', 'coriander', 'cilantro', 'mint', 'thyme', 'rosemary', 'dill', 'chive', 'sage', 'spinach', 'kale', 'lettuce', 'rocket', 'arugula', 'cucumber', 'courgette', 'zucchini', 'aubergine', 'eggplant', 'mushroom', 'ginger', 'avocado', 'cabbage', 'broccoli', 'cauliflower', 'squash', 'pumpkin', 'corn', 'pea', 'fennel', 'beetroot', 'scallion', 'herb']],
    ['Cupboard', ['salt', 'peppercorn', 'flour', 'sugar', 'rice', 'pasta', 'spaghetti', 'noodle', 'gnocchi', 'oat', 'lentil', 'chickpea', 'bean', 'honey', 'soy', 'mustard', 'cumin', 'paprika', 'cinnamon', 'spice', 'yeast', 'stock', 'chocolate', 'nut', 'almond', 'walnut', 'seed', 'wine', 'water']],
]; // prettier-ignore

const OTHER_AISLE = 'Other';

/** How the list reads, top to bottom: fresh things first. */
const AISLE_ORDER = [
    'Produce',
    'Bakery',
    'Meat & fish',
    'Dairy & eggs',
    'Cupboard',
    'Frozen',
    OTHER_AISLE,
];

/** Which aisle an ingredient is probably in, from the words in its name. */
export function aisleFor(name: string): string {
    const stems = words(name);
    const match = AISLES.find(([, keywords]) =>
        keywords.some((keyword) => stems.includes(keyword)),
    );

    return match?.[0] ?? OTHER_AISLE;
}

/**
 * Sets aside recipe rows for things the user always has: a row is a staple
 * when every word of one of their staples is in its name, so "salt" covers
 * "sea salt". Rows typed in by hand, or kept on purpose, always stay.
 */
export function splitOffStaples(
    rows: ShoppingListRow[],
    staples: string[],
): { kept: ShoppingListRow[]; skipped: ShoppingListRow[] } {
    const stapleWords = staples
        .map(words)
        .filter((stapleWords) => stapleWords.length > 0);
    const kept: ShoppingListRow[] = [];
    const skipped: ShoppingListRow[] = [];

    for (const row of rows) {
        const nameWords = words(row.name);
        const isStaple =
            row.recipe !== null &&
            !row.keep_staple &&
            stapleWords.some((staple) =>
                staple.every((word) => nameWords.includes(word)),
            );

        (isStaple ? skipped : kept).push(row);
    }

    return { kept, skipped };
}

/**
 * Merges rows for the same ingredient ("garlic" from two recipes) into one
 * line, adding up amounts that share a unit ("3 + 4 cloves" → "7 cloves"),
 * then groups the lines by aisle. A line is ticked once all its rows are.
 */
export function buildShoppingList(
    rows: ShoppingListRow[],
): ShoppingListAisle[] {
    const groups = new Map<string, ShoppingListRow[]>();

    for (const row of rows) {
        const key = words(row.name).join(' ');
        groups.set(key, [...(groups.get(key) ?? []), row]);
    }

    const aisles = new Map<string, ShoppingListLine[]>();

    for (const [key, group] of groups) {
        const line: ShoppingListLine = {
            key,
            ids: group.map((row) => row.id),
            name: group[0].name,
            quantity: mergeQuantities(group),
            sources: [
                ...new Set(
                    group.flatMap((row) =>
                        row.recipe ? [row.recipe.title] : [],
                    ),
                ),
            ],
            isChecked: group.every((row) => row.is_checked),
        };
        const aisle = aisleFor(line.name);

        aisles.set(aisle, [...(aisles.get(aisle) ?? []), line]);
    }

    return AISLE_ORDER.filter((name) => aisles.has(name)).map((name) => ({
        name,
        lines: aisles.get(name) ?? [],
    }));
}

function mergeQuantities(rows: ShoppingListRow[]): string {
    const totals = new Map<string, { unit: string; amount: number }>();
    const loose: string[] = [];

    for (const row of rows) {
        const unit = row.unit?.trim() ?? '';
        const amount =
            row.amount === null ? null : parseIngredientAmount(row.amount);

        if (amount === null) {
            const text = [scaleIngredientAmount(row.amount, row.scale), unit]
                .filter(Boolean)
                .join(' ');

            if (text) {
                loose.push(text);
            }

            continue;
        }

        const unitKey = words(unit).join(' ');
        const total = totals.get(unitKey) ?? { unit, amount: 0 };
        total.amount += amount * row.scale;
        totals.set(unitKey, total);
    }

    return [
        ...[...totals.values()].map(({ unit, amount }) =>
            [formatAmountForDisplay(formatScaledAmount(amount)), unit]
                .filter(Boolean)
                .join(' '),
        ),
        ...loose,
    ].join(' + ');
}

/** Lowercase word stems, so "Tomatoes" and "tomato" match. */
function words(text: string): string[] {
    return text
        .toLowerCase()
        .split(/[^a-zà-ÿ]+/)
        .filter(Boolean)
        .map((word) => {
            if (word.endsWith('ies')) {
                return `${word.slice(0, -3)}y`;
            }

            if (word.endsWith('oes') || word.endsWith('ches')) {
                return word.slice(0, -2);
            }

            return word.endsWith('s') && !word.endsWith('ss')
                ? word.slice(0, -1)
                : word;
        });
}
