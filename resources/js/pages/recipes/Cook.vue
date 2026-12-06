<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Mic,
    MicOff,
    Pause,
    Play,
    Sun,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import CookFinished from '@/components/recipes/CookFinished.vue';
import { Button } from '@/components/ui/button';
import { useCookTimers } from '@/composables/useCookTimers';
import { useVoiceCommands } from '@/composables/useVoiceCommands';
import { useWakeLock } from '@/composables/useWakeLock';
import {
    clearCookProgress,
    loadCookProgress,
    saveCookProgress,
} from '@/lib/cook-progress';
import { clampServings, formatIngredientQuantity } from '@/lib/recipe-servings';
import {
    findStepIngredients,
    findStepTimers,
    formatClock,
    formatDuration,
} from '@/lib/recipe-steps';
import type { Recipe } from '@/types';

/**
 * Cook mode: one step per screen with the ingredients and timers that step
 * needs. Steps move with the buttons, arrow keys, a swipe, or by voice.
 * Servings come from the recipe page via `?servings=`.
 */
type Props = {
    recipe: Recipe;
};

const props = defineProps<Props>();
const page = usePage();

const servings = computed(() => {
    const requested = Number(
        new URL(page.url, 'http://cookbook.local').searchParams.get('servings'),
    );

    return props.recipe.servings && requested > 0
        ? clampServings(requested)
        : props.recipe.servings;
});
const scaleFactor = computed(() =>
    props.recipe.servings && servings.value
        ? servings.value / props.recipe.servings
        : 1,
);

const steps = computed(() =>
    props.recipe.steps.map((step, index) => ({
        ...step,
        timers: findStepTimers(step.instruction).map((timer, timerIndex) => ({
            ...timer,
            id: `step-${index}-${timerIndex}`,
        })),
        uses: findStepIngredients(
            step.instruction,
            props.recipe.ingredients,
        ).map((ingredient) => ({
            id: ingredient.id,
            name: ingredient.name,
            quantity: formatIngredientQuantity(
                ingredient.amount,
                ingredient.unit,
                scaleFactor.value,
            ),
        })),
    })),
);

const stepIndex = ref(0);
const step = computed(() => steps.value[stepIndex.value]);
const nextStep = computed(() => steps.value[stepIndex.value + 1]);
const isLastStep = computed(() => stepIndex.value === steps.value.length - 1);
const isFinished = ref(false);
const minutesCooked = ref<number | null>(null);
let startedAt = Date.now();

function goTo(index: number): void {
    if (isFinished.value) {
        return;
    }

    stepIndex.value = Math.min(Math.max(index, 0), steps.value.length - 1);
}

// Reopen on the step you left, and remember each move for "Resume cooking".
onMounted(() => {
    const progress = loadCookProgress();

    if (progress?.recipeId === props.recipe.id) {
        goTo(progress.stepIndex);
        startedAt = progress.startedAt ?? startedAt;
    }

    watch(
        stepIndex,
        (index) =>
            saveCookProgress({
                recipeId: props.recipe.id,
                stepIndex: index,
                stepCount: steps.value.length,
                startedAt,
            }),
        { immediate: steps.value.length > 0 },
    );
});

function finish(): void {
    const minutes = Math.round((Date.now() - startedAt) / 60_000);

    minutesCooked.value = minutes > 0 ? minutes : null;
    isFinished.value = true;
    clearCookProgress();
    window.scrollTo({ top: 0 });
}

const { timers, find, start, pause, dismiss } = useCookTimers();
const { isAwake } = useWakeLock();

// Timers from other steps keep running; they live in the dock up top.
const dockTimers = computed(() =>
    timers.value.filter(
        (timer) => !timer.id.startsWith(`step-${stepIndex.value}-`),
    ),
);

function stepOfTimer(timerId: string): number {
    return Number(timerId.split('-')[1]);
}

function startCurrentTimer(): void {
    const timer = step.value?.timers.find((candidate) => {
        const state = find(candidate.id);

        return state === undefined || !state.isRunning;
    });

    if (timer) {
        start(timer.id, timer.label, timer.seconds);
    }
}

function pauseCurrentTimers(): void {
    step.value?.timers.forEach((timer) => pause(timer.id));
}

const voice = useVoiceCommands({
    next: () => goTo(stepIndex.value + 1),
    back: () => goTo(stepIndex.value - 1),
    previous: () => goTo(stepIndex.value - 1),
    timer: startCurrentTimer,
    start: startCurrentTimer,
    pause: pauseCurrentTimers,
    stop: pauseCurrentTimers,
});

function handleKeydown(event: KeyboardEvent): void {
    if (
        event.target instanceof HTMLElement &&
        event.target.closest('input, textarea')
    ) {
        return;
    }

    if (event.key === 'ArrowRight') {
        goTo(stepIndex.value + 1);
    } else if (event.key === 'ArrowLeft') {
        goTo(stepIndex.value - 1);
    }
}

let touchStartX: number | null = null;

function handleTouchStart(event: TouchEvent): void {
    touchStartX = event.touches[0]?.clientX ?? null;
}

function handleTouchEnd(event: TouchEvent): void {
    const endX = event.changedTouches[0]?.clientX;

    if (
        touchStartX !== null &&
        endX !== undefined &&
        Math.abs(endX - touchStartX) > 60
    ) {
        goTo(stepIndex.value + (endX < touchStartX ? 1 : -1));
    }

    touchStartX = null;
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Head :title="`Cooking · ${recipe.title}`" />

    <CookFinished
        v-if="isFinished"
        :recipe="recipe"
        :servings="servings"
        :minutes-cooked="minutesCooked"
    />
    <div
        v-else
        class="flex min-h-svh flex-col bg-background"
        @touchstart.passive="handleTouchStart"
        @touchend.passive="handleTouchEnd"
    >
        <div
            class="mx-auto flex w-full max-w-3xl flex-1 flex-col px-5 pt-5 pb-6 sm:px-8 sm:pt-8 sm:pb-10"
        >
            <header class="flex items-center gap-3">
                <Link
                    :href="RecipeController.show(recipe.id)"
                    aria-label="Exit cook mode"
                    class="grid size-11 shrink-0 place-items-center rounded-full bg-muted transition-colors hover:bg-accent"
                >
                    <X class="size-5" />
                </Link>
                <p class="min-w-0 flex-1 truncate font-medium">
                    {{ recipe.title }}
                    <span v-if="servings" class="text-muted-foreground"
                        >· for {{ servings }}</span
                    >
                </p>
                <span
                    v-if="isAwake"
                    class="hidden items-center gap-1.5 text-xs text-muted-foreground sm:flex"
                    title="Your screen stays on while you cook"
                >
                    <Sun class="size-4" />
                    Screen stays on
                </span>
                <button
                    v-if="voice.isSupported.value"
                    type="button"
                    :aria-pressed="voice.isListening.value"
                    :aria-label="
                        voice.isListening.value
                            ? 'Stop listening for voice commands'
                            : 'Listen for voice commands'
                    "
                    class="grid size-11 shrink-0 place-items-center rounded-full transition-colors"
                    :class="
                        voice.isListening.value
                            ? 'bg-herb text-herb-foreground'
                            : 'bg-muted hover:bg-accent'
                    "
                    @click="voice.toggle"
                >
                    <Mic v-if="voice.isListening.value" class="size-5" />
                    <MicOff v-else class="size-5" />
                </button>
            </header>

            <template v-if="step">
                <div
                    aria-hidden="true"
                    class="mt-5 grid gap-1.5"
                    :style="{
                        gridTemplateColumns: `repeat(${steps.length}, minmax(0, 1fr))`,
                    }"
                >
                    <span
                        v-for="(_, index) in steps"
                        :key="index"
                        class="h-1 rounded-full transition-colors"
                        :class="
                            index < stepIndex
                                ? 'bg-foreground'
                                : index === stepIndex
                                  ? 'bg-primary'
                                  : 'bg-border'
                        "
                    />
                </div>

                <div v-if="dockTimers.length" class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="timer in dockTimers"
                        :key="timer.id"
                        type="button"
                        class="flex h-10 items-center gap-2 rounded-full px-4 text-sm font-medium tabular-nums transition-colors"
                        :class="
                            timer.isDone
                                ? 'animate-pulse bg-primary text-primary-foreground'
                                : 'bg-muted'
                        "
                        @click="goTo(stepOfTimer(timer.id))"
                    >
                        Step {{ stepOfTimer(timer.id) + 1 }} ·
                        {{
                            timer.isDone
                                ? "time's up"
                                : formatClock(timer.remainingSeconds)
                        }}
                    </button>
                </div>

                <main class="mt-8 flex flex-1 flex-col">
                    <p
                        class="text-xs font-semibold tracking-[0.1em] text-primary uppercase"
                    >
                        Step {{ stepIndex + 1 }} of {{ steps.length }}
                    </p>
                    <p
                        aria-live="polite"
                        class="mt-3 font-display text-[2.125rem] leading-[1.12] sm:text-5xl sm:leading-[1.1]"
                    >
                        {{ step.instruction }}
                    </p>

                    <div v-if="step.uses.length" class="mt-7">
                        <p
                            class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            You'll need
                        </p>
                        <ul class="mt-2.5 flex flex-wrap gap-2">
                            <li
                                v-for="ingredient in step.uses"
                                :key="ingredient.id"
                                class="rounded-xl border border-border bg-card px-3 py-2"
                            >
                                <strong
                                    v-if="ingredient.quantity"
                                    class="font-semibold"
                                    >{{ ingredient.quantity }}</strong
                                >
                                {{ ingredient.name }}
                            </li>
                        </ul>
                    </div>

                    <div class="flex-1" />

                    <div class="mt-8 grid gap-3">
                        <template v-for="timer in step.timers" :key="timer.id">
                            <div
                                v-if="find(timer.id)?.isDone"
                                class="flex items-center gap-4 rounded-2xl bg-primary p-4 pl-5 text-primary-foreground"
                            >
                                <p class="flex-1 font-display text-3xl">
                                    Time's up
                                </p>
                                <Button
                                    variant="ink"
                                    class="bg-primary-foreground text-primary hover:bg-primary-foreground/90"
                                    @click="dismiss(timer.id)"
                                >
                                    Done
                                </Button>
                            </div>
                            <div
                                v-else
                                class="flex items-center gap-4 rounded-2xl bg-primary/10 p-3.5 pl-5"
                            >
                                <div class="flex-1">
                                    <p class="text-sm text-primary">
                                        {{ formatDuration(timer.seconds) }}
                                        timer
                                    </p>
                                    <p
                                        class="font-display text-[2.5rem] leading-none tabular-nums"
                                    >
                                        {{
                                            formatClock(
                                                find(timer.id)
                                                    ?.remainingSeconds ??
                                                    timer.seconds,
                                            )
                                        }}
                                    </p>
                                </div>
                                <Button
                                    v-if="find(timer.id)?.isRunning"
                                    variant="outline"
                                    size="lg"
                                    @click="pause(timer.id)"
                                >
                                    <Pause />
                                    Pause
                                </Button>
                                <Button
                                    v-else
                                    size="lg"
                                    @click="
                                        start(
                                            timer.id,
                                            timer.label,
                                            timer.seconds,
                                        )
                                    "
                                >
                                    <Play class="fill-current" />
                                    {{ find(timer.id) ? 'Resume' : 'Start' }}
                                </Button>
                            </div>
                        </template>
                    </div>

                    <p
                        v-if="voice.isListening.value"
                        class="mt-4 text-center text-sm text-muted-foreground"
                    >
                        Listening — say “next”, “back” or “timer”.
                    </p>

                    <nav aria-label="Steps" class="mt-4 flex gap-2.5">
                        <button
                            type="button"
                            aria-label="Previous step"
                            :disabled="stepIndex === 0"
                            class="grid size-16 shrink-0 place-items-center rounded-2xl border border-input bg-card transition-opacity disabled:opacity-40"
                            @click="goTo(stepIndex - 1)"
                        >
                            <ChevronLeft class="size-5" />
                        </button>
                        <button
                            v-if="isLastStep"
                            type="button"
                            class="flex h-16 flex-1 items-center justify-between rounded-2xl bg-foreground px-6 text-left text-background"
                            @click="finish"
                        >
                            <span>
                                <span class="block text-xs opacity-70"
                                    >All done</span
                                >
                                <span class="block font-medium"
                                    >Finish cooking</span
                                >
                            </span>
                            <ChevronRight class="size-5" />
                        </button>
                        <button
                            v-else
                            type="button"
                            class="flex h-16 min-w-0 flex-1 items-center justify-between gap-4 rounded-2xl bg-foreground px-6 text-left text-background"
                            @click="goTo(stepIndex + 1)"
                        >
                            <span class="min-w-0">
                                <span class="block text-xs opacity-70"
                                    >Next · step {{ stepIndex + 2 }}</span
                                >
                                <span class="block truncate font-medium">{{
                                    nextStep?.instruction
                                }}</span>
                            </span>
                            <ChevronRight class="size-5 shrink-0" />
                        </button>
                    </nav>
                </main>
            </template>

            <main
                v-else
                class="flex flex-1 flex-col items-start justify-center gap-4"
            >
                <p class="font-display text-4xl">
                    This recipe has no steps yet.
                </p>
                <Button as-child variant="ink">
                    <Link :href="RecipeController.edit(recipe.id)"
                        >Add the method</Link
                    >
                </Button>
            </main>
        </div>
    </div>
</template>
