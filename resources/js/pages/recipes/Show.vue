<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { clampServings, scaleIngredientAmount } from '@/lib/recipe-servings';
import type { BreadcrumbItem, Recipe } from '@/types';

type Props = {
    recipe: Recipe;
};

const props = defineProps<Props>();
const minimumServings = 1;
const maximumServings = 99;
const selectedServings = ref<number | null>(props.recipe.servings);
const headerCard = ref<HTMLElement | null>(null);
const headerImageHeight = ref<number | null>(null);
let headerResizeObserver: ResizeObserver | null = null;

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
    },
    {
        title: props.recipe.title,
        href: RecipeController.show(props.recipe.id),
    },
];

function destroyRecipe(): void {
    if (!window.confirm(`Delete "${props.recipe.title}"?`)) {
        return;
    }

    const action = RecipeController.destroy(props.recipe.id);

    router.visit(action.url, {
        method: action.method,
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function totalMinutes(): number | null {
    if (
        props.recipe.prep_minutes === null &&
        props.recipe.cook_minutes === null
    ) {
        return null;
    }

    return (props.recipe.prep_minutes ?? 0) + (props.recipe.cook_minutes ?? 0);
}

const canAdjustServings = computed(
    () => props.recipe.servings !== null && props.recipe.servings > 0,
);

const servingsInput = computed({
    get: (): string => selectedServings.value?.toString() ?? '',
    set: (value: string | number): void => {
        if (!canAdjustServings.value) {
            return;
        }

        const parsedValue = Number.parseInt(String(value), 10);

        if (Number.isNaN(parsedValue)) {
            return;
        }

        selectedServings.value = clampServings(
            parsedValue,
            minimumServings,
            maximumServings,
        );
    },
});

const scaledIngredients = computed(() =>
    props.recipe.ingredients.map((ingredient) => {
        const amount =
            canAdjustServings.value && selectedServings.value !== null
                ? scaleIngredientAmount(
                      ingredient.amount,
                      selectedServings.value / props.recipe.servings!,
                  )
                : ingredient.amount;

        return {
            ...ingredient,
            scaledAmount: amount,
        };
    }),
);

function setSelectedServings(value: number): void {
    if (!canAdjustServings.value) {
        return;
    }

    selectedServings.value = clampServings(
        value,
        minimumServings,
        maximumServings,
    );
}

function syncHeaderImageHeight(): void {
    if (typeof window === 'undefined') {
        return;
    }

    if (window.innerWidth < 1280 || headerCard.value === null) {
        headerImageHeight.value = null;

        return;
    }

    headerImageHeight.value = Math.round(headerCard.value.offsetHeight);
}

onMounted(() => {
    syncHeaderImageHeight();

    if (headerCard.value !== null) {
        headerResizeObserver = new ResizeObserver(() => {
            syncHeaderImageHeight();
        });
        headerResizeObserver.observe(headerCard.value);
    }

    window.addEventListener('resize', syncHeaderImageHeight);
});

onBeforeUnmount(() => {
    headerResizeObserver?.disconnect();
    window.removeEventListener('resize', syncHeaderImageHeight);
});
</script>

<template>
    <Head :title="recipe.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem] xl:items-start"
            >
                <section
                    ref="headerCard"
                    class="grid gap-5 rounded-[2rem] border border-border/70 bg-background/78 p-6"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-4"
                    >
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full border border-primary/20 bg-primary/14 px-3 py-1 text-xs font-medium tracking-[0.14em] uppercase"
                                >
                                    {{ recipe.status }}
                                </span>
                                <span
                                    class="rounded-full border border-border/60 bg-card/70 px-3 py-1 text-xs font-medium tracking-[0.14em] text-muted-foreground uppercase"
                                >
                                    {{ recipe.visibility }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                <p
                                    class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                                >
                                    Recipe details
                                </p>
                                <h1
                                    class="text-3xl font-semibold tracking-tight"
                                >
                                    {{ recipe.title }}
                                </h1>
                                <p
                                    class="max-w-3xl text-sm leading-6 text-muted-foreground"
                                >
                                    {{
                                        recipe.description ||
                                        'No description yet. Add notes when you want more context for the next time you cook it.'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-3 xl:justify-end">
                            <Button variant="outline" as-child>
                                <Link :href="RecipeController.edit(recipe.id)">
                                    Edit recipe
                                </Link>
                            </Button>
                            <Button
                                variant="destructive"
                                @click="destroyRecipe"
                            >
                                Delete recipe
                            </Button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3 text-sm">
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ recipe.ingredients.length }} ingredients
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ recipe.steps.length }} steps
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{
                                totalMinutes() !== null
                                    ? `${totalMinutes()} min total`
                                    : 'Time not set'
                            }}
                        </div>
                    </div>
                </section>

                <section
                    v-if="recipe.primary_image"
                    class="overflow-hidden rounded-[2rem] border border-border/70 bg-card/80 xl:sticky xl:top-24 xl:self-start"
                    :style="
                        headerImageHeight !== null
                            ? { height: `${headerImageHeight}px` }
                            : undefined
                    "
                >
                    <img
                        :src="recipe.primary_image.url"
                        :alt="recipe.primary_image.alt"
                        class="h-56 w-full object-cover md:h-64 xl:h-full"
                    />
                </section>
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="grid gap-6">
                    <section
                        class="rounded-[2rem] border border-border/70 bg-background/74 p-6"
                    >
                        <div class="mb-5 space-y-1">
                            <h2 class="text-xl font-semibold tracking-tight">
                                Ingredients
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ recipe.ingredients.length }} items, scaled to
                                the current servings value.
                            </p>
                        </div>

                        <ul class="grid gap-3">
                            <li
                                v-for="ingredient in scaledIngredients"
                                :key="ingredient.id"
                                class="rounded-[1.5rem] border border-border/60 bg-card/65 px-4 py-3"
                            >
                                <p class="font-medium">
                                    {{
                                        [
                                            ingredient.scaledAmount,
                                            ingredient.unit,
                                            ingredient.name,
                                        ]
                                            .filter(Boolean)
                                            .join(' ')
                                    }}
                                </p>
                                <p
                                    v-if="ingredient.notes"
                                    class="mt-1 text-sm leading-6 text-muted-foreground"
                                >
                                    {{ ingredient.notes }}
                                </p>
                            </li>
                        </ul>
                    </section>

                    <section
                        class="rounded-[2rem] border border-border/70 bg-background/74 p-6"
                    >
                        <div class="mb-5 space-y-1">
                            <h2 class="text-xl font-semibold tracking-tight">
                                Method
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Follow the steps in order and refine the
                                instructions when you improve the dish.
                            </p>
                        </div>

                        <ol class="grid gap-4">
                            <li
                                v-for="step in recipe.steps"
                                :key="step.id"
                                class="grid gap-2 rounded-[1.5rem] border border-border/60 bg-card/65 px-4 py-4"
                            >
                                <span
                                    class="text-[0.68rem] font-semibold tracking-[0.22em] text-muted-foreground uppercase"
                                >
                                    Step {{ step.position }}
                                </span>
                                <p class="text-sm leading-7">
                                    {{ step.instruction }}
                                </p>
                            </li>
                        </ol>
                    </section>
                </div>

                <aside class="grid gap-4 xl:sticky xl:top-24 xl:self-start">
                    <section
                        class="rounded-[2rem] border border-border/70 bg-background/74 p-5"
                    >
                        <div class="mb-4 space-y-1">
                            <h2 class="text-lg font-semibold tracking-tight">
                                Quick facts
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                The numbers you usually want at a glance.
                            </p>
                        </div>

                        <div class="space-y-4">
                            <div
                                class="space-y-3 border-b border-border/60 pb-4"
                            >
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <p class="text-sm font-medium">
                                            Servings
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Adjust to scale ingredient amounts.
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Button
                                            variant="outline"
                                            size="icon-sm"
                                            :disabled="
                                                !canAdjustServings ||
                                                selectedServings ===
                                                    minimumServings
                                            "
                                            @click="
                                                setSelectedServings(
                                                    (selectedServings ??
                                                        minimumServings) - 1,
                                                )
                                            "
                                        >
                                            -
                                        </Button>
                                        <Input
                                            v-model="servingsInput"
                                            type="number"
                                            min="1"
                                            max="99"
                                            inputmode="numeric"
                                            placeholder="Not set"
                                            :disabled="!canAdjustServings"
                                            class="w-20 appearance-none rounded-full text-center [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                        />
                                        <Button
                                            variant="outline"
                                            size="icon-sm"
                                            :disabled="
                                                !canAdjustServings ||
                                                selectedServings ===
                                                    maximumServings
                                            "
                                            @click="
                                                setSelectedServings(
                                                    (selectedServings ??
                                                        minimumServings) + 1,
                                                )
                                            "
                                        >
                                            +
                                        </Button>
                                    </div>
                                </div>

                                <p
                                    v-if="!canAdjustServings"
                                    class="text-xs leading-5 text-muted-foreground"
                                >
                                    Save a servings value on the recipe to
                                    unlock ingredient scaling.
                                </p>
                            </div>

                            <dl class="grid gap-3 text-sm">
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <dt class="text-muted-foreground">
                                        Prep time
                                    </dt>
                                    <dd>
                                        {{
                                            recipe.prep_minutes !== null
                                                ? `${recipe.prep_minutes} min`
                                                : 'Not set'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <dt class="text-muted-foreground">
                                        Cook time
                                    </dt>
                                    <dd>
                                        {{
                                            recipe.cook_minutes !== null
                                                ? `${recipe.cook_minutes} min`
                                                : 'Not set'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <dt class="text-muted-foreground">
                                        Total time
                                    </dt>
                                    <dd>
                                        {{
                                            totalMinutes() !== null
                                                ? `${totalMinutes()} min`
                                                : 'Not set'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <dt class="text-muted-foreground">
                                        Updated
                                    </dt>
                                    <dd>{{ formatDate(recipe.updated_at) }}</dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <dt class="text-muted-foreground">
                                        Created
                                    </dt>
                                    <dd>{{ formatDate(recipe.created_at) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section
                        class="rounded-[2rem] border border-border/70 bg-background/74 p-5"
                    >
                        <div class="mb-4 space-y-1">
                            <h2 class="text-lg font-semibold tracking-tight">
                                Cookbooks
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Where this recipe currently lives.
                            </p>
                        </div>

                        <div
                            v-if="recipe.cookbooks.length === 0"
                            class="space-y-3 rounded-[1.5rem] border border-dashed border-border/80 bg-card/45 p-4"
                        >
                            <p class="text-sm leading-6 text-muted-foreground">
                                This recipe is not in any cookbook yet.
                            </p>
                            <Button variant="outline" as-child>
                                <Link :href="CookbookController.index()">
                                    Open cookbooks
                                </Link>
                            </Button>
                        </div>

                        <div v-else class="flex flex-wrap gap-2">
                            <span
                                v-for="cookbook in recipe.cookbooks"
                                :key="cookbook.id"
                                class="rounded-full border border-border/60 bg-card/80 px-3 py-1 text-xs font-medium"
                            >
                                {{ cookbook.name }}
                            </span>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
