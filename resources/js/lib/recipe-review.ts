import {
    formatScaledAmount,
    parseIngredientAmount,
} from './recipe-servings.ts';

/** Units that say "roughly", with real measures to offer for one of each. */
const VAGUE_UNITS: Record<string, Array<[number, string]>> = {
    glug: [[1, 'tbsp'], [2, 'tbsp']],
    splash: [[1, 'tsp'], [1, 'tbsp']],
    drizzle: [[1, 'tsp'], [1, 'tbsp']],
    dollop: [[1, 'tbsp'], [2, 'tbsp']],
    knob: [[15, 'g'], [30, 'g']],
    handful: [[25, 'g'], [50, 'g']],
}; // prettier-ignore

export type VagueAmount = {
    /** How the recipe says it: "a glug", "2 handfuls". */
    written: string;
    /** Measures to pick from instead, scaled to how many were asked for. */
    options: Array<{ amount: string; unit: string }>;
};

/**
 * An amount we can't scale or shop for, like "a glug" of oil, with a couple
 * of real measures to swap in. Null when the amount is fine as it is.
 */
export function findVagueAmount(ingredient: {
    amount: string;
    unit: string;
}): VagueAmount | null {
    const unit = ingredient.unit.trim().toLowerCase();
    const measures = VAGUE_UNITS[unit] ?? VAGUE_UNITS[unit.replace(/e?s$/, '')];
    const count = parseIngredientAmount(ingredient.amount || '1');

    if (!measures || count === null) {
        return null;
    }

    return {
        written:
            count === 1
                ? `${/^[aeiou]/.test(unit) ? 'an' : 'a'} ${unit}`
                : `${ingredient.amount.trim()} ${unit}`,
        options: measures.map(([amount, measureUnit]) => ({
            amount: formatScaledAmount(amount * count),
            unit: measureUnit,
        })),
    };
}

// The first words of a sentence that starts something new in the pan.
const ACTION_WORDS = new Set(
    [
        'add', 'bake', 'boil', 'bring', 'cook', 'cover', 'drain', 'finish',
        'fold', 'fry', 'heat', 'leave', 'mix', 'place', 'pour', 'put', 'remove',
        'return', 'roast', 'scatter', 'season', 'serve', 'simmer', 'spoon',
        'sprinkle', 'stir', 'tip', 'toss', 'transfer', 'whisk', 'meanwhile',
        'then', 'once', 'when', 'while', 'after', 'finally',
    ],
); // prettier-ignore

const MIN_PART_LENGTH = 40;

/**
 * Splits a step that reads like two ("…cook for 2 min. Tip in the beans…")
 * at the sentence break nearest its middle, when the next sentence starts a
 * new action and both halves are substantial. Null when it reads as one.
 */
export function findStepSplit(instruction: string): [string, string] | null {
    const text = instruction.trim();
    let best: [string, string] | null = null;

    for (const match of text.matchAll(/[.!?]\s+(?=[A-Z])/g)) {
        const cut = match.index + 1;
        const before = text.slice(0, cut).trim();
        const after = text.slice(cut).trim();
        const firstWord = after.split(/[\s,]/)[0].toLowerCase();

        if (
            before.length < MIN_PART_LENGTH ||
            after.length < MIN_PART_LENGTH ||
            !ACTION_WORDS.has(firstWord)
        ) {
            continue;
        }

        if (
            best === null ||
            Math.abs(before.length - after.length) <
                Math.abs(best[0].length - best[1].length)
        ) {
            best = [before, after];
        }
    }

    return best;
}
