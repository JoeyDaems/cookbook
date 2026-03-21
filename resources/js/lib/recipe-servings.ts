const DECIMAL_AMOUNT_PATTERN = /^\d+(?:\.\d+)?$/;
const FRACTION_AMOUNT_PATTERN = /^(\d+)\/(\d+)$/;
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
        return Number(trimmedAmount);
    }

    const fractionMatch = trimmedAmount.match(FRACTION_AMOUNT_PATTERN);

    if (fractionMatch === null) {
        return null;
    }

    const numerator = Number(fractionMatch[1]);
    const denominator = Number(fractionMatch[2]);

    if (denominator === 0) {
        return null;
    }

    return numerator / denominator;
}

export function formatScaledAmount(value: number): string {
    const roundedValue =
        Math.round((value + Number.EPSILON) * 10 ** DISPLAY_PRECISION) /
        10 ** DISPLAY_PRECISION;

    return roundedValue
        .toFixed(DISPLAY_PRECISION)
        .replace(/\.?0+$/, '');
}

export function scaleIngredientAmount(
    amount: string | null,
    scaleFactor: number,
): string | null {
    if (amount === null) {
        return null;
    }

    const parsedAmount = parseIngredientAmount(amount);

    if (parsedAmount === null) {
        return amount;
    }

    return formatScaledAmount(parsedAmount * scaleFactor);
}
