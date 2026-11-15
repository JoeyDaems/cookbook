const DECIMAL_AMOUNT_PATTERN = /^\d+(?:[.,]\d+)?$/;
const FRACTION_AMOUNT_PATTERN = /^(?:(\d+)\s+)?(\d+)\/(\d+)$/;
const DISPLAY_PRECISION = 3;

export function clampServings(
    value: number,
    minimum = 1,
    maximum = 99,
): number {
    return Math.min(Math.max(Math.round(value), minimum), maximum);
}

export function parseIngredientAmount(amount: string): number | null {
    const trimmedAmount = amount.trim();

    if (trimmedAmount === '') {
        return null;
    }

    if (DECIMAL_AMOUNT_PATTERN.test(trimmedAmount)) {
        return Number(trimmedAmount.replace(',', '.'));
    }

    const fractionMatch = trimmedAmount.match(FRACTION_AMOUNT_PATTERN);

    if (fractionMatch === null) {
        return null;
    }

    const wholeNumber = Number(fractionMatch[1] ?? 0);
    const numerator = Number(fractionMatch[2]);
    const denominator = Number(fractionMatch[3]);

    if (denominator === 0) {
        return null;
    }

    return wholeNumber + numerator / denominator;
}

export function formatScaledAmount(value: number): string {
    const roundedValue =
        Math.round((value + Number.EPSILON) * 10 ** DISPLAY_PRECISION) /
        10 ** DISPLAY_PRECISION;

    return roundedValue.toFixed(DISPLAY_PRECISION).replace(/\.?0+$/, '');
}

const DISPLAY_FRACTIONS: Array<[number, string]> = [
    [1 / 8, '⅛'],
    [1 / 4, '¼'],
    [1 / 3, '⅓'],
    [1 / 2, '½'],
    [2 / 3, '⅔'],
    [3 / 4, '¾'],
];

/**
 * Makes an amount read like a cookbook: "1.5" → "1½", "0.333" → "⅓",
 * "1/2" → "½". Anything without a close common fraction is left as is.
 */
export function formatAmountForDisplay(amount: string): string {
    const value = parseIngredientAmount(amount);

    if (value === null || Number.isInteger(value)) {
        return amount;
    }

    const whole = Math.floor(value);
    const fraction = DISPLAY_FRACTIONS.find(
        ([fractionValue]) => Math.abs(value - whole - fractionValue) < 0.02,
    );

    if (fraction === undefined) {
        return amount;
    }

    return whole === 0 ? fraction[1] : `${whole}${fraction[1]}`;
}

export function scaleIngredientAmount(
    amount: string | null,
    scaleFactor: number,
): string | null {
    if (amount === null || scaleFactor === 1) {
        return amount;
    }

    const parsedAmount = parseIngredientAmount(amount);

    if (parsedAmount === null) {
        return amount;
    }

    return formatScaledAmount(parsedAmount * scaleFactor);
}

/**
 * The amount + unit an ingredient line shows after scaling, e.g. "1½ tbsp".
 * Empty when the ingredient has neither (e.g. "salt, to taste").
 */
export function formatIngredientQuantity(
    amount: string | null,
    unit: string | null,
    scaleFactor: number,
): string {
    const scaledAmount = scaleIngredientAmount(amount, scaleFactor);

    return [
        scaledAmount === null ? null : formatAmountForDisplay(scaledAmount),
        unit,
    ]
        .filter((part) => part !== null && part !== '')
        .join(' ');
}
