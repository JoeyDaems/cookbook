const DAY_MS = 24 * 60 * 60 * 1000;

/** 1 → "1st", 2 → "2nd", 11 → "11th", 23 → "23rd". */
export function ordinal(value: number): string {
    const lastTwo = value % 100;
    const suffix =
        lastTwo >= 11 && lastTwo <= 13
            ? 'th'
            : ({ 1: 'st', 2: 'nd', 3: 'rd' }[value % 10] ?? 'th');

    return `${value}${suffix}`;
}

/**
 * When a recipe was last cooked, the way you'd say it: "today",
 * "yesterday", "on Tuesday" within the week, otherwise "on 3 Mar"
 * (with the year once it's a different one).
 */
export function formatCookedAt(
    cookedAt: string | Date,
    now = new Date(),
): string {
    const date = new Date(cookedAt);
    const days = Math.round((startOfDay(now) - startOfDay(date)) / DAY_MS);

    if (days <= 0) {
        return 'today';
    }

    if (days === 1) {
        return 'yesterday';
    }

    if (days < 7) {
        return `on ${date.toLocaleDateString('en-GB', { weekday: 'long' })}`;
    }

    return `on ${date.toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        ...(date.getFullYear() === now.getFullYear()
            ? {}
            : { year: 'numeric' }),
    })}`;
}

function startOfDay(date: Date): number {
    return new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    ).getTime();
}
