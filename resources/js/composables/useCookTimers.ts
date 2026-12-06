import { computed, onBeforeUnmount, ref } from 'vue';
import type { ComputedRef } from 'vue';

export type CookTimer = {
    id: string;
    label: string;
    totalSeconds: number;
    /** Seconds left, recomputed on every tick. */
    remainingSeconds: number;
    isRunning: boolean;
    isDone: boolean;
};

type TimerState = {
    id: string;
    label: string;
    totalSeconds: number;
    /** Wall-clock end time while running; null while paused. */
    endsAt: number | null;
    /** Seconds left at the moment it was paused. */
    pausedRemaining: number;
    isDone: boolean;
};

/**
 * Several countdowns that keep running while you move between steps. When one
 * reaches zero it beeps and vibrates until dismissed or restarted.
 * Timers are keyed by an id the caller chooses (e.g. "step-2-0").
 */
export function useCookTimers(): {
    timers: ComputedRef<CookTimer[]>;
    find: (id: string) => CookTimer | undefined;
    start: (id: string, label: string, seconds: number) => void;
    pause: (id: string) => void;
    dismiss: (id: string) => void;
} {
    const states = ref<TimerState[]>([]);
    const now = ref(Date.now());
    let ticker: number | null = null;
    let audioContext: AudioContext | null = null;

    const timers = computed<CookTimer[]>(() =>
        states.value.map((state) => ({
            id: state.id,
            label: state.label,
            totalSeconds: state.totalSeconds,
            remainingSeconds: remainingFor(state),
            isRunning: state.endsAt !== null && !state.isDone,
            isDone: state.isDone,
        })),
    );

    function remainingFor(state: TimerState): number {
        if (state.isDone) {
            return 0;
        }

        return state.endsAt === null
            ? state.pausedRemaining
            : Math.max(0, (state.endsAt - now.value) / 1000);
    }

    function tick(): void {
        now.value = Date.now();

        for (const state of states.value) {
            if (
                state.endsAt !== null &&
                !state.isDone &&
                state.endsAt <= now.value
            ) {
                state.isDone = true;
                state.endsAt = null;
                alertFinished();
            }
        }

        if (!states.value.some((state) => state.endsAt !== null)) {
            stopTicking();
        }
    }

    function ensureTicking(): void {
        if (ticker === null) {
            ticker = window.setInterval(tick, 250);
        }
    }

    function stopTicking(): void {
        if (ticker !== null) {
            window.clearInterval(ticker);
            ticker = null;
        }
    }

    /** Three short beeps. The audio context is created on the first Start tap so browsers allow it. */
    function alertFinished(): void {
        navigator.vibrate?.([300, 150, 300, 150, 300]);

        if (audioContext === null) {
            return;
        }

        for (let beep = 0; beep < 3; beep++) {
            const startAt = audioContext.currentTime + beep * 0.35;
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            oscillator.frequency.value = 880;
            gain.gain.setValueAtTime(0.25, startAt);
            gain.gain.exponentialRampToValueAtTime(0.001, startAt + 0.25);
            oscillator.connect(gain).connect(audioContext.destination);
            oscillator.start(startAt);
            oscillator.stop(startAt + 0.25);
        }
    }

    function start(id: string, label: string, seconds: number): void {
        audioContext ??= new AudioContext();
        now.value = Date.now();

        const existing = states.value.find((state) => state.id === id);
        const resumeFrom =
            existing && !existing.isDone && existing.endsAt === null
                ? existing.pausedRemaining
                : seconds;
        const state: TimerState = {
            id,
            label,
            totalSeconds: seconds,
            endsAt: now.value + resumeFrom * 1000,
            pausedRemaining: resumeFrom,
            isDone: false,
        };

        states.value = existing
            ? states.value.map((current) =>
                  current.id === id ? state : current,
              )
            : [...states.value, state];

        ensureTicking();
    }

    function pause(id: string): void {
        const state = states.value.find((current) => current.id === id);

        if (state && state.endsAt !== null) {
            state.pausedRemaining = remainingFor(state);
            state.endsAt = null;
        }
    }

    function dismiss(id: string): void {
        states.value = states.value.filter((state) => state.id !== id);
    }

    function find(id: string): CookTimer | undefined {
        return timers.value.find((timer) => timer.id === id);
    }

    onBeforeUnmount(() => {
        stopTicking();
        void audioContext?.close();
    });

    return { timers, find, start, pause, dismiss };
}
