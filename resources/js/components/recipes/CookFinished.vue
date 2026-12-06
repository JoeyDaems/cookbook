<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import RecipeCookController from '@/actions/App/Http/Controllers/RecipeCookController';
import InputError from '@/components/InputError.vue';
import RecipePhoto from '@/components/recipes/RecipePhoto.vue';
import { Button } from '@/components/ui/button';
import { ordinal } from '@/lib/recipe-history';
import { formatDuration } from '@/lib/recipe-steps';
import type { Recipe, RecipeCookVerdict } from '@/types';

/**
 * The "Nicely done" screen at the end of cook mode. Saving logs the cook
 * (with how it went) and adds the note to the recipe's notes; closing
 * leaves without logging anything.
 */
type Props = {
    recipe: Recipe;
    servings: number | null;
    minutesCooked: number | null;
};

const props = defineProps<Props>();

const form = useForm<{
    servings: number | null;
    verdict: RecipeCookVerdict | null;
    note: string;
}>({
    servings: props.servings,
    verdict: null,
    note: '',
});

const verdicts = [
    { value: 'again', label: 'Make it again' },
    { value: 'tweaks', label: 'Needs tweaks' },
] as const;

const timesCooked = props.recipe.cooks_count + 1;

function save(): void {
    const action = RecipeCookController.store(props.recipe.id);

    form.transform((data) => ({ ...data, note: data.note.trim() })).submit(
        action.method,
        action.url,
    );
}
</script>

<template>
    <form
        class="page-enter mx-auto flex min-h-svh w-full max-w-lg flex-col px-5 pt-5 pb-8 sm:px-8 sm:pt-8"
        @submit.prevent="save"
    >
        <div class="flex justify-end">
            <Link
                :href="RecipeController.show(recipe.id)"
                aria-label="Close without saving"
                class="grid size-11 place-items-center rounded-full bg-muted transition-colors hover:bg-accent"
            >
                <X class="size-5" />
            </Link>
        </div>

        <RecipePhoto
            :image="recipe.primary_image"
            :seed="recipe.id"
            use-thumbnail
            class="mx-auto mt-4 size-40 rounded-full shadow-[0_40px_60px_-36px_rgb(60_30_10/0.6)]"
        />

        <h1
            class="mt-8 text-center font-display text-6xl leading-none tracking-[-0.02em]"
        >
            Nicely <em>done.</em>
        </h1>
        <p class="mt-4 text-center text-lg text-muted-foreground">
            {{
                [
                    servings ? `${recipe.title} for ${servings}` : recipe.title,
                    minutesCooked ? formatDuration(minutesCooked * 60) : null,
                ]
                    .filter(Boolean)
                    .join(' · ')
            }}
        </p>
        <p class="mt-1 text-center font-medium text-primary">
            {{
                timesCooked === 1
                    ? 'Your first time making it.'
                    : `That's your ${ordinal(timesCooked)} time making it.`
            }}
        </p>

        <div
            role="group"
            aria-label="How did it go?"
            class="mt-9 grid grid-cols-2 gap-2"
        >
            <button
                v-for="verdict in verdicts"
                :key="verdict.value"
                type="button"
                :aria-pressed="form.verdict === verdict.value"
                class="h-12 rounded-2xl border font-medium transition-colors"
                :class="
                    form.verdict === verdict.value
                        ? 'border-foreground bg-foreground text-background'
                        : 'border-input hover:bg-accent'
                "
                @click="
                    form.verdict =
                        form.verdict === verdict.value ? null : verdict.value
                "
            >
                {{ verdict.label }}
            </button>
        </div>
        <InputError :message="form.errors.verdict" class="mt-2" />

        <label for="cook-note" class="mt-8 font-medium">
            Anything to remember next time?
        </label>
        <textarea
            id="cook-note"
            v-model="form.note"
            rows="3"
            placeholder="Less chilli, more burrata…"
            class="mt-2 field-sizing-content min-h-24 w-full resize-none rounded-2xl border border-input bg-card px-4 py-3 text-lg outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
        />
        <p class="mt-2 text-sm text-muted-foreground">
            Gets added to your notes on the recipe.
        </p>
        <InputError :message="form.errors.note" />

        <span class="flex-1" />

        <Button
            type="submit"
            variant="ink"
            size="lg"
            class="mt-10 w-full"
            :disabled="form.processing"
        >
            Save &amp; close
        </Button>
    </form>
</template>
