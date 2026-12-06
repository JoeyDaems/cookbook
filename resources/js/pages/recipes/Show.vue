<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Check,
    ChevronLeft,
    ListPlus,
    Minus,
    Pencil,
    Play,
    Plus,
    Timer,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import ShoppingListController from '@/actions/App/Http/Controllers/ShoppingListController';
import RecipePhoto from '@/components/recipes/RecipePhoto.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatCookedAt } from '@/lib/recipe-history';
import { clampServings, formatIngredientQuantity } from '@/lib/recipe-servings';
import {
    findStepIngredients,
    findStepTimers,
    formatDuration,
} from '@/lib/recipe-steps';
import { hostOf } from '@/lib/utils';
import type { Recipe } from '@/types';

type Props = {
    recipe: Recipe;
    isOnShoppingList: boolean;
};

const props = defineProps<Props>();

const servings = ref<number | null>(props.recipe.servings);

// "Cooked 6 times · last on Tuesday · needs tweaks"
const cookHistory = computed(() => {
    const lastCook = props.recipe.last_cook;

    if (!lastCook) {
        return null;
    }

    const count = props.recipe.cooks_count;

    return [
        count === 1 ? 'Cooked once' : `Cooked ${count} times`,
        `last ${formatCookedAt(lastCook.cooked_at)}`,
        lastCook.verdict === 'tweaks' ? 'needs tweaks' : null,
    ]
        .filter(Boolean)
        .join(' · ');
});
const canAdjustServings = computed(
    () => props.recipe.servings !== null && props.recipe.servings > 0,
);
const scaleFactor = computed(() =>
    canAdjustServings.value && servings.value !== null
        ? servings.value / props.recipe.servings!
        : 1,
);

const ingredients = computed(() =>
    props.recipe.ingredients.map((ingredient) => ({
        ...ingredient,
        quantity: formatIngredientQuantity(
            ingredient.amount,
            ingredient.unit,
            scaleFactor.value,
        ),
    })),
);

const steps = computed(() =>
    props.recipe.steps.map((step) => ({
        ...step,
        timers: findStepTimers(step.instruction),
        uses: findStepIngredients(step.instruction, ingredients.value),
    })),
);

// Ticked-off ingredients while gathering; local to this visit on purpose.
// Adds the ingredients at the servings shown; adding again updates them.
const isAddingToList = ref(false);

function addToShoppingList(): void {
    const action = ShoppingListController.addRecipe(props.recipe.id);

    router.visit(action.url, {
        method: action.method,
        data: { servings: servings.value },
        preserveScroll: true,
        onStart: () => (isAddingToList.value = true),
        onFinish: () => (isAddingToList.value = false),
    });
}

const gatheredIngredientIds = ref(new Set<number>());

function toggleGathered(ingredientId: number): void {
    const gathered = new Set(gatheredIngredientIds.value);

    if (gathered.has(ingredientId)) {
        gathered.delete(ingredientId);
    } else {
        gathered.add(ingredientId);
    }

    gatheredIngredientIds.value = gathered;
}

function changeServings(by: number): void {
    if (servings.value !== null) {
        servings.value = clampServings(servings.value + by);
    }
}

// Cook mode picks up the servings chosen here.
const cookHref = computed(() =>
    RecipeController.cook(props.recipe.id, {
        query:
            servings.value !== props.recipe.servings
                ? { servings: servings.value }
                : {},
    }),
);

function minutesLabel(minutes: number | null): string {
    return minutes === null ? '—' : formatDuration(minutes * 60);
}

function destroyRecipe(): void {
    if (!window.confirm(`Delete "${props.recipe.title}"?`)) {
        return;
    }

    router.visit(RecipeController.destroy(props.recipe.id));
}
</script>

<template>
    <Head :title="recipe.title" />

    <AppLayout>
        <div class="page-enter px-4 pb-24 sm:px-8">
            <div class="flex items-center gap-2 py-4">
                <Link
                    :href="RecipeController.index()"
                    class="-ml-2 flex h-11 items-center gap-1 rounded-xl px-2 font-medium text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ChevronLeft class="size-5" />
                    Recipes
                </Link>
                <div class="ml-auto flex gap-2">
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Delete recipe"
                        class="text-muted-foreground"
                        @click="destroyRecipe"
                    >
                        <Trash2 />
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="RecipeController.edit(recipe.id)">
                            <Pencil />
                            Edit
                        </Link>
                    </Button>
                </div>
            </div>

            <section
                class="flex flex-wrap items-center gap-x-14 gap-y-10 pt-6 pb-16"
            >
                <div class="min-w-0 flex-[999_1_30rem]">
                    <div
                        v-if="
                            recipe.cookbooks.length || recipe.status === 'draft'
                        "
                        class="flex flex-wrap gap-2"
                    >
                        <span
                            v-if="recipe.status === 'draft'"
                            class="rounded-full border border-dashed border-input px-3 py-1 text-sm font-medium text-muted-foreground"
                        >
                            Draft
                        </span>
                        <Link
                            v-for="cookbook in recipe.cookbooks"
                            :key="cookbook.id"
                            :href="CookbookController.show(cookbook.id)"
                            class="rounded-full bg-secondary px-3 py-1 text-sm font-medium text-secondary-foreground transition-opacity hover:opacity-80"
                        >
                            {{ cookbook.name }}
                        </Link>
                    </div>

                    <h1
                        class="mt-6 font-display text-[3.25rem] leading-[0.95] tracking-[-0.02em] text-balance sm:text-7xl lg:text-[5rem]"
                    >
                        {{ recipe.title }}
                    </h1>
                    <p
                        v-if="recipe.description"
                        class="mt-6 max-w-xl text-lg leading-relaxed text-foreground/80"
                    >
                        {{ recipe.description }}
                    </p>
                    <a
                        v-if="hostOf(recipe.source_url)"
                        :href="recipe.source_url ?? undefined"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-3 inline-block text-sm text-muted-foreground underline decoration-border underline-offset-4 hover:text-foreground"
                    >
                        From {{ hostOf(recipe.source_url) }}
                    </a>

                    <dl class="mt-8 flex flex-wrap gap-x-10 gap-y-4">
                        <div>
                            <dt
                                class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                            >
                                Prep
                            </dt>
                            <dd class="mt-1 font-display text-3xl leading-none">
                                {{ minutesLabel(recipe.prep_minutes) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                            >
                                Cook
                            </dt>
                            <dd class="mt-1 font-display text-3xl leading-none">
                                {{ minutesLabel(recipe.cook_minutes) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                            >
                                Serves
                            </dt>
                            <dd class="mt-1 font-display text-3xl leading-none">
                                {{ servings ?? '—' }}
                            </dd>
                        </div>
                    </dl>

                    <Button
                        v-if="recipe.steps.length"
                        as-child
                        size="lg"
                        class="mt-10"
                    >
                        <Link :href="cookHref">
                            <Play class="fill-current" />
                            Start cooking
                        </Link>
                    </Button>
                </div>

                <RecipePhoto
                    :image="recipe.primary_image"
                    :seed="recipe.id"
                    class="aspect-square max-w-[35rem] flex-[1_1_22rem] rounded-[1.75rem]"
                />
            </section>

            <div
                class="flex flex-wrap items-start gap-x-16 gap-y-12 border-t border-border pt-14"
            >
                <section
                    aria-labelledby="ingredients-heading"
                    class="flex-[1_1_20rem] rounded-3xl border border-border bg-card p-6 sm:p-7 lg:sticky lg:top-28"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <h2
                            id="ingredients-heading"
                            class="font-display text-4xl"
                        >
                            Ingredients
                        </h2>
                        <div
                            v-if="canAdjustServings"
                            role="group"
                            aria-label="Servings"
                            class="flex items-center gap-1 rounded-full bg-muted p-1"
                        >
                            <button
                                type="button"
                                aria-label="Fewer servings"
                                :disabled="servings === 1"
                                class="grid size-9 place-items-center rounded-full bg-card transition-opacity disabled:opacity-40"
                                @click="changeServings(-1)"
                            >
                                <Minus class="size-4" />
                            </button>
                            <span
                                aria-live="polite"
                                class="min-w-24 text-center font-medium tabular-nums"
                            >
                                {{ servings }}
                                {{ servings === 1 ? 'serving' : 'servings' }}
                            </span>
                            <button
                                type="button"
                                aria-label="More servings"
                                :disabled="servings === 99"
                                class="grid size-9 place-items-center rounded-full bg-card transition-opacity disabled:opacity-40"
                                @click="changeServings(1)"
                            >
                                <Plus class="size-4" />
                            </button>
                        </div>
                    </div>

                    <ul v-if="ingredients.length" class="mt-5">
                        <li
                            v-for="ingredient in ingredients"
                            :key="ingredient.id"
                            class="border-t border-border/70"
                        >
                            <button
                                type="button"
                                :aria-pressed="
                                    gatheredIngredientIds.has(ingredient.id)
                                "
                                class="flex w-full items-start gap-3.5 py-3.5 text-left"
                                @click="toggleGathered(ingredient.id)"
                            >
                                <span
                                    class="mt-0.5 grid size-[1.375rem] shrink-0 place-items-center rounded-full border-[1.5px] transition-colors"
                                    :class="
                                        gatheredIngredientIds.has(ingredient.id)
                                            ? 'border-herb bg-herb text-herb-foreground'
                                            : 'border-input text-transparent'
                                    "
                                >
                                    <Check class="size-3.5 stroke-[3]" />
                                </span>
                                <span
                                    class="transition-colors"
                                    :class="
                                        gatheredIngredientIds.has(ingredient.id)
                                            ? 'text-muted-foreground line-through decoration-input'
                                            : ''
                                    "
                                >
                                    <strong
                                        v-if="ingredient.quantity"
                                        class="font-semibold tabular-nums"
                                    >
                                        {{ ingredient.quantity }}
                                    </strong>
                                    {{ ingredient.name
                                    }}<span
                                        v-if="ingredient.notes"
                                        class="text-muted-foreground"
                                        >, {{ ingredient.notes }}</span
                                    >
                                </span>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="mt-5 text-muted-foreground">
                        No ingredients yet.
                    </p>
                    <p
                        v-if="ingredients.length"
                        class="mt-4 text-sm text-muted-foreground"
                    >
                        Tap to tick off as you gather.
                    </p>
                    <div
                        v-if="ingredients.length"
                        class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border/70 pt-5"
                    >
                        <Button
                            variant="outline"
                            :disabled="isAddingToList"
                            @click="addToShoppingList"
                        >
                            <ListPlus />
                            {{
                                isOnShoppingList
                                    ? 'Update shopping list'
                                    : 'Add to shopping list'
                            }}
                        </Button>
                        <Link
                            v-if="isOnShoppingList"
                            :href="ShoppingListController.index()"
                            class="text-sm font-medium underline decoration-border underline-offset-4 hover:decoration-current"
                        >
                            On your list · view it
                        </Link>
                    </div>
                </section>

                <section
                    aria-labelledby="method-heading"
                    class="min-w-0 flex-[999_1_30rem]"
                >
                    <h2 id="method-heading" class="font-display text-4xl">
                        Method
                    </h2>
                    <ol v-if="steps.length" class="mt-6">
                        <li
                            v-for="(step, index) in steps"
                            :key="step.id"
                            class="flex gap-7 border-t border-border py-7"
                        >
                            <span
                                aria-hidden="true"
                                class="w-10 shrink-0 font-display text-[3.5rem] leading-[0.8] text-primary"
                            >
                                {{ index + 1 }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-lg leading-relaxed">
                                    {{ step.instruction }}
                                </p>
                                <div
                                    v-if="
                                        step.timers.length || step.uses.length
                                    "
                                    class="mt-3.5 flex flex-wrap gap-2 text-sm"
                                >
                                    <span
                                        v-for="timer in step.timers"
                                        :key="timer.label"
                                        class="flex h-8 items-center gap-1.5 rounded-full bg-primary/10 px-3 font-medium text-primary"
                                    >
                                        <Timer class="size-4" />
                                        {{ formatDuration(timer.seconds) }}
                                    </span>
                                    <span
                                        v-for="ingredient in step.uses"
                                        :key="ingredient.id"
                                        class="flex h-8 items-center rounded-full bg-muted px-3 text-foreground/80"
                                    >
                                        {{
                                            [
                                                ingredient.quantity,
                                                ingredient.name,
                                            ]
                                                .filter(Boolean)
                                                .join(' ')
                                        }}
                                    </span>
                                </div>
                            </div>
                        </li>
                    </ol>
                    <p v-else class="mt-6 text-muted-foreground">
                        No steps yet.
                        <Link
                            :href="RecipeController.edit(recipe.id)"
                            class="font-medium text-primary hover:underline"
                        >
                            Add the method
                        </Link>
                    </p>

                    <aside
                        v-if="recipe.notes || recipe.last_cook"
                        aria-labelledby="notes-heading"
                        class="mt-10 rounded-3xl bg-note p-6 text-note-foreground sm:p-7"
                    >
                        <h3
                            id="notes-heading"
                            class="font-display text-[1.75rem]"
                        >
                            Your notes
                        </h3>
                        <p
                            v-if="recipe.notes"
                            class="mt-2 text-lg leading-relaxed whitespace-pre-line"
                        >
                            {{ recipe.notes }}
                        </p>
                        <p
                            v-if="recipe.last_cook"
                            class="mt-3 text-sm opacity-80"
                        >
                            {{ cookHistory }}
                        </p>
                    </aside>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
