export type IngredientParts = {
    amount: string;
    unit: string;
    name: string;
    notes: string;
};

const UNITS = new Set(
    [
        'g', 'gram', 'kg', 'mg', 'ml', 'l', 'litre', 'liter', 'dl', 'cl',
        'tsp', 'teaspoon', 'tbsp', 'tablespoon', 'cup', 'oz', 'ounce', 'lb',
        'pound', 'pinch', 'handful', 'bunch', 'clove', 'sprig', 'slice', 'can',
        'tin', 'jar', 'stick', 'knob', 'piece', 'packet', 'sheet', 'dash',
        'drop', 'head', 'stalk', 'fillet', 'splash', 'glug', 'drizzle', 'dollop',
    ].flatMap((unit) => [unit, `${unit}s`, `${unit}es`]),
); // prettier-ignore

const UNICODE_FRACTIONS: Record<string, string> = {
    '⅛': '1/8', '¼': '1/4', '⅓': '1/3', '½': '1/2', '⅔': '2/3', '¾': '3/4',
}; // prettier-ignore

// "1", "1.5", "1/2", "1 1/2", "2-3", "2 to 3"; glued units like "500g" are split first.
const AMOUNT_PATTERN =
    /^(\d+(?:[.,]\d+)?(?:\s+\d+\/\d+|\/\d+)?(?:\s*(?:-|–|to)\s*\d+(?:[.,]\d+)?)?)\s*/;

/**
 * Splits a line typed the way you'd say it into the fields we store:
 * "1½ tbsp olive oil, divided" → { amount: "1 1/2", unit: "tbsp",
 * name: "olive oil", notes: "divided" }. Unknown units stay in the name.
 */
export function parseIngredientLine(line: string): IngredientParts {
    let rest = normalizeFractions(line.trim());
    const commaIndex = rest.indexOf(',');
    const notes = commaIndex === -1 ? '' : rest.slice(commaIndex + 1).trim();

    if (commaIndex !== -1) {
        rest = rest.slice(0, commaIndex).trim();
    }

    rest = rest.replace(
        /^(\d+(?:[.,]\d+)?)([a-z]+)\b/i,
        (match, number, unit) =>
            UNITS.has(unit.toLowerCase()) ? `${number} ${unit}` : match,
    );

    let amount = '';
    const amountMatch = rest.match(AMOUNT_PATTERN);

    if (amountMatch) {
        amount = amountMatch[1].replace(/\s*(?:–|to)\s*/, '-');
        rest = rest.slice(amountMatch[0].length);
    } else if (/^an?\s/i.test(rest)) {
        // "a pinch of salt" counts as one pinch, but "a lemon" stays a name.
        const afterArticle = rest.replace(/^an?\s+/i, '');

        if (UNITS.has(firstWord(afterArticle))) {
            amount = '1';
            rest = afterArticle;
        }
    }

    let unit = '';

    if (UNITS.has(firstWord(rest))) {
        unit = rest.split(/\s+/)[0];
        rest = rest
            .slice(unit.length)
            .trim()
            .replace(/^of\s+/i, '');
    }

    return { amount, unit, name: rest.trim(), notes };
}

/** The line an ingredient is shown as while editing; the inverse of the parser. */
export function composeIngredientLine(parts: IngredientParts): string {
    const main = [parts.amount, parts.unit, parts.name]
        .map((part) => part.trim())
        .filter(Boolean)
        .join(' ');

    return parts.notes.trim() ? `${main}, ${parts.notes.trim()}` : main;
}

function firstWord(text: string): string {
    return (text.split(/\s+/)[0] ?? '').toLowerCase().replace(/\.$/, '');
}

function normalizeFractions(text: string): string {
    return text.replace(/(\d)?\s*([⅛¼⅓½⅔¾])/g, (_, whole, fraction) =>
        whole
            ? `${whole} ${UNICODE_FRACTIONS[fraction]}`
            : UNICODE_FRACTIONS[fraction],
    );
}

/**
 * Turns a pasted list into clean rows: one per line, with bullets and
 * numbering ("-", "•", "1.", "2)", "Step 3:") removed and blank lines dropped.
 */
export function splitPastedList(text: string): string[] {
    return text
        .split(/\r?\n/)
        .map((line) =>
            line
                .replace(/^\s*(?:[-•*▢□]\s+|(?:step\s*)?\d+[.):]\s+)/i, '')
                .trim(),
        )
        .filter(Boolean);
}
