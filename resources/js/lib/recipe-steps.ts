export type StepTimer = {
    /** The words in the step that produced the timer, e.g. "5–7 minutes". */
    label: string;
    seconds: number;
};

// A number (or range, where the lower bound wins) followed by a time unit.
const DURATION_PATTERN =
    /(\d+(?:[.,]\d+)?)(?:\s*(?:-|–|to)\s*\d+(?:[.,]\d+)?)?\s*(hours?|hrs?|minutes?|mins?|seconds?|secs?)\b/gi;

// Descriptors and filler that would link unrelated ingredients ("white" beans
// vs "white" wine) if we matched on them.
const IGNORED_WORDS = new Set([
    'and', 'any', 'baby', 'big', 'black', 'can', 'cans', 'chopped', 'clove',
    'cloves', 'dark', 'diced', 'dried', 'extra', 'for', 'free', 'fresh',
    'green', 'ground', 'grated', 'jar', 'large', 'leaf', 'leaves', 'light',
    'medium', 'minced', 'plain', 'range', 'red', 'ripe', 'salted', 'sliced',
    'small', 'sweet', 'the', 'tin', 'tins', 'unsalted', 'virgin', 'white',
    'whole', 'with', 'yellow',
]); // prettier-ignore

/**
 * Finds cooking durations in a step so cook mode can offer a timer for each,
 * e.g. "Simmer for 20 minutes" → [{ label: "20 minutes", seconds: 1200 }].
 */
export function findStepTimers(instruction: string): StepTimer[] {
    return [...instruction.matchAll(DURATION_PATTERN)]
        .map((match) => {
            const value = Number(match[1].replace(',', '.'));
            const unit = match[2].toLowerCase();
            const secondsPerUnit = unit.startsWith('h')
                ? 3600
                : unit.startsWith('m')
                  ? 60
                  : 1;

            return {
                label: match[0],
                seconds: Math.round(value * secondsPerUnit),
            };
        })
        .filter((timer) => timer.seconds > 0);
}

/**
 * Returns the ingredients a step mentions, matching on the meaningful words of
 * each ingredient name ("cherry tomatoes" is used by "add the tomatoes").
 */
export function findStepIngredients<T extends { name: string }>(
    instruction: string,
    ingredients: T[],
): T[] {
    const stepWords = new Set(meaningfulWordStems(instruction));

    return ingredients.filter((ingredient) =>
        meaningfulWordStems(ingredient.name).some((stem) =>
            stepWords.has(stem),
        ),
    );
}

/** "45 sec", "6 min", "1 min 30 sec", "1 h 15 min", "2 h". */
export function formatDuration(totalSeconds: number): string {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    if (hours > 0) {
        return minutes > 0 ? `${hours} h ${minutes} min` : `${hours} h`;
    }

    if (minutes > 0) {
        return seconds > 0 ? `${minutes} min ${seconds} sec` : `${minutes} min`;
    }

    return `${seconds} sec`;
}

/** A countdown face: "4:05", or "1:02:09" once it runs past an hour. */
export function formatClock(totalSeconds: number): string {
    const safeSeconds = Math.max(0, Math.ceil(totalSeconds));
    const hours = Math.floor(safeSeconds / 3600);
    const minutes = Math.floor((safeSeconds % 3600) / 60);
    const seconds = String(safeSeconds % 60).padStart(2, '0');

    return hours > 0
        ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}`
        : `${minutes}:${seconds}`;
}

function meaningfulWordStems(text: string): string[] {
    return (text.toLowerCase().match(/\p{L}+/gu) ?? [])
        .filter((word) => word.length >= 3 && !IGNORED_WORDS.has(word))
        .map((word) => word.replace(/s$/, '').replace(/e$/, ''));
}
