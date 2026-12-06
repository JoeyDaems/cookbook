/**
 * Remembers where you are in cook mode on this device, so the library can
 * offer "Resume cooking" and cook mode can reopen on the same step. Only the
 * most recent recipe is kept, and it is forgotten after 12 hours or once you
 * finish. Storage can be unavailable (private mode), so every call is guarded.
 * `startedAt` survives resuming, so the finish screen can say how long it took.
 */
export type CookProgress = {
    recipeId: number;
    stepIndex: number;
    stepCount: number;
    startedAt: number;
    savedAt: number;
};

const STORAGE_KEY = 'cookbook:cook-progress';
const FORGET_AFTER_MS = 12 * 60 * 60 * 1000;

export function loadCookProgress(now = Date.now()): CookProgress | null {
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        const progress = stored ? (JSON.parse(stored) as CookProgress) : null;

        return progress && now - progress.savedAt < FORGET_AFTER_MS
            ? progress
            : null;
    } catch {
        return null;
    }
}

export function saveCookProgress(
    progress: Omit<CookProgress, 'savedAt'>,
): void {
    try {
        window.localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({ ...progress, savedAt: Date.now() }),
        );
    } catch {
        // Not remembering progress is fine.
    }
}

export function clearCookProgress(): void {
    try {
        window.localStorage.removeItem(STORAGE_KEY);
    } catch {
        // Nothing to clear.
    }
}
