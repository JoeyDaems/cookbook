<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookMarked,
    ChefHat,
    Clock3,
    Minus,
    Pencil,
    Plus,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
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
</script>

<template>
    <Head :title="recipe.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="page-enter flex flex-1 flex-col px-4 py-6 sm:px-6 lg:px-8 lg:py-10"
        >
            <section
                class="overflow-hidden rounded-[2rem] border border-border/70 bg-card/70 shadow-[0_32px_80px_-62px_rgba(32,40,31,0.75)] lg:grid lg:min-h-[32rem] lg:grid-cols-[1.08fr_0.92fr]"
            >
                <div class="flex flex-col justify-between p-7 sm:p-10 lg:p-12">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full bg-secondary px-3 py-1.5 text-[0.65rem] font-bold tracking-[0.14em] text-secondary-foreground uppercase"
                            >
                                {{
                                    recipe.status === 'published'
                                        ? 'Ready to cook'
                                        : 'Draft recipe'
                                }}
                            </span>
                            <span
                                class="text-[0.65rem] font-bold tracking-[0.14em] text-muted-foreground uppercase"
                            >
                                {{ recipe.visibility }}
                            </span>
                        </div>

                        <h1
                            class="mt-7 max-w-3xl font-display text-5xl leading-[0.96] font-bold tracking-[-0.055em] sm:text-6xl xl:text-7xl"
                        >
                            {{ recipe.title }}
                        </h1>
                        <p
                            class="mt-6 max-w-2xl text-base leading-7 text-muted-foreground"
                        >
                            {{
                                recipe.description ||
                                'A recipe in progress. Add a short note about what makes it worth cooking again.'
                            }}
                        </p>
                    </div>

                    <div class="mt-10">
                        <dl
                            class="grid max-w-2xl grid-cols-2 gap-x-6 gap-y-5 border-y border-border/80 py-5 sm:grid-cols-4"
                        >
                            <div>
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Clock3 class="size-3.5" />
                                    Prep
                                </dt>
                                <dd class="mt-1 text-sm font-bold">
                                    {{
                                        recipe.prep_minutes !== null
                                            ? `${recipe.prep_minutes} min`
                                            : '—'
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <ChefHat class="size-3.5" />
                                    Cook
                                </dt>
                                <dd class="mt-1 text-sm font-bold">
                                    {{
                                        recipe.cook_minutes !== null
                                            ? `${recipe.cook_minutes} min`
                                            : '—'
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Clock3 class="size-3.5" />
                                    Total
                                </dt>
                                <dd class="mt-1 text-sm font-bold">
                                    {{
                                        totalMinutes() !== null
                                            ? `${totalMinutes()} min`
                                            : '—'
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Users class="size-3.5" />
                                    Serves
                                </dt>
                                <dd class="mt-1 text-sm font-bold">
                                    {{ recipe.servings ?? '—' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-6 flex flex-wrap gap-3">
                            <Button as-child>
                                <Link :href="RecipeController.edit(recipe.id)">
                                    <Pencil class="size-4" />
                                    Edit recipe
                                </Link>
                            </Button>
                            <Button variant="ghost" @click="destroyRecipe">
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </div>

                <div
                    class="relative min-h-80 overflow-hidden bg-secondary lg:min-h-full"
                >
                    <img
                        v-if="recipe.primary_image"
                        :src="recipe.primary_image.url"
                        :alt="recipe.primary_image.alt"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 hover:scale-[1.025]"
                    />
                    <div
                        v-else
                        class="absolute inset-0 flex items-center justify-center overflow-hidden bg-[linear-gradient(145deg,#52664e,#8a7355)]"
                    >
                        <ChefHat class="size-44 text-white/15" />
                        <div
                            class="absolute inset-6 rounded-[1.5rem] border border-white/15"
                        />
                    </div>
                </div>
            </section>

            <div
                class="mt-12 grid gap-12 xl:grid-cols-[23rem_minmax(0,1fr)] xl:items-start"
            >
                <aside class="grid gap-8 xl:sticky xl:top-30">
                    <section>
                        <div
                            class="flex items-end justify-between gap-4 border-b border-border pb-4"
                        >
                            <div>
                                <p
                                    class="text-[0.65rem] font-bold tracking-[0.18em] text-primary uppercase"
                                >
                                    Gather
                                </p>
                                <h2
                                    class="mt-1 font-display text-3xl font-bold"
                                >
                                    Ingredients
                                </h2>
                            </div>

                            <div
                                v-if="canAdjustServings"
                                class="flex items-center gap-1"
                            >
                                <Button
                                    variant="outline"
                                    size="icon-sm"
                                    :disabled="
                                        selectedServings === minimumServings
                                    "
                                    aria-label="Decrease servings"
                                    @click="
                                        setSelectedServings(
                                            (selectedServings ??
                                                minimumServings) - 1,
                                        )
                                    "
                                >
                                    <Minus class="size-3.5" />
                                </Button>
                                <Input
                                    v-model="servingsInput"
                                    type="number"
                                    min="1"
                                    max="99"
                                    inputmode="numeric"
                                    aria-label="Servings"
                                    class="h-8 w-14 appearance-none rounded-full px-1 text-center text-xs font-bold [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                />
                                <Button
                                    variant="outline"
                                    size="icon-sm"
                                    :disabled="
                                        selectedServings === maximumServings
                                    "
                                    aria-label="Increase servings"
                                    @click="
                                        setSelectedServings(
                                            (selectedServings ??
                                                minimumServings) + 1,
                                        )
                                    "
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                            </div>
                        </div>

                        <ul class="divide-y divide-border/75">
                            <li
                                v-for="ingredient in scaledIngredients"
                                :key="ingredient.id"
                                class="py-4"
                            >
                                <div class="flex gap-4">
                                    <span
                                        class="w-20 shrink-0 text-sm font-bold text-primary"
                                    >
                                        {{
                                            [
                                                ingredient.scaledAmount,
                                                ingredient.unit,
                                            ]
                                                .filter(Boolean)
                                                .join(' ') || '—'
                                        }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold">
                                            {{ ingredient.name }}
                                        </p>
                                        <p
                                            v-if="ingredient.notes"
                                            class="mt-1 text-xs leading-5 text-muted-foreground"
                                        >
                                            {{ ingredient.notes }}
                                        </p>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <section class="border-t border-border pt-6">
                        <div class="flex items-center gap-2">
                            <BookMarked class="size-4 text-primary" />
                            <h2 class="text-sm font-bold">Filed in</h2>
                        </div>

                        <div
                            v-if="recipe.cookbooks.length"
                            class="mt-3 flex flex-wrap gap-2"
                        >
                            <Link
                                v-for="cookbook in recipe.cookbooks"
                                :key="cookbook.id"
                                :href="CookbookController.show(cookbook.id)"
                                class="rounded-full bg-secondary px-3 py-1.5 text-xs font-semibold text-secondary-foreground transition-colors hover:bg-accent"
                            >
                                {{ cookbook.name }}
                            </Link>
                        </div>
                        <p
                            v-else
                            class="mt-2 text-sm leading-6 text-muted-foreground"
                        >
                            Not in a cookbook yet.
                            <Link
                                :href="CookbookController.index()"
                                class="font-semibold text-foreground underline decoration-primary/40 underline-offset-4"
                            >
                                Browse cookbooks
                            </Link>
                        </p>
                    </section>
                </aside>

                <section>
                    <div class="border-b border-border pb-5">
                        <p
                            class="text-[0.65rem] font-bold tracking-[0.18em] text-primary uppercase"
                        >
                            Make
                        </p>
                        <h2
                            class="mt-1 font-display text-4xl font-bold sm:text-5xl"
                        >
                            Method
                        </h2>
                    </div>

                    <ol class="divide-y divide-border/75">
                        <li
                            v-for="step in recipe.steps"
                            :key="step.id"
                            class="grid gap-5 py-8 sm:grid-cols-[4rem_minmax(0,1fr)] sm:py-10"
                        >
                            <span
                                class="font-display text-4xl font-bold text-primary/70 sm:text-5xl"
                            >
                                {{ String(step.position).padStart(2, '0') }}
                            </span>
                            <p
                                class="max-w-3xl text-base leading-8 text-foreground/90 sm:text-lg sm:leading-9"
                            >
                                {{ step.instruction }}
                            </p>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
