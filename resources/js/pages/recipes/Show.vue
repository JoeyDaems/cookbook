<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
</script>

<template>
    <Head :title="recipe.title" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <div class="space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <span
                            class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                        >
                            {{ recipe.status }}
                        </span>
                        <span
                            class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                        >
                            {{ recipe.visibility }}
                        </span>
                    </div>

                    <Heading
                        :title="recipe.title"
                        :description="
                            recipe.description ||
                            'No description yet. Edit the recipe when you want to add more context.'
                        "
                    />
                </div>

                <div class="flex flex-wrap gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="RecipeController.edit(recipe.id)"
                            >Edit recipe</Link
                        >
                    </Button>
                    <Button variant="destructive" @click="destroyRecipe">
                        Delete recipe
                    </Button>
                </div>
            </div>

            <div
                v-if="recipe.primary_image"
                class="overflow-hidden rounded-2xl border bg-card"
            >
                <img
                    :src="recipe.primary_image.url"
                    :alt="recipe.primary_image.alt"
                    class="aspect-[16/7] w-full object-cover"
                />
            </div>

            <div class="grid gap-4 xl:grid-cols-[320px_1fr]">
                <div class="grid gap-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                            <CardDescription>
                                The quick facts you will usually want at a
                                glance.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-3 text-sm">
                            <div class="space-y-3 border-b pb-3">
                                <div
                                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="space-y-1">
                                        <span class="text-muted-foreground">
                                            Servings
                                        </span>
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
                                            class="w-20 appearance-none text-center [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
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
                                    class="text-xs text-muted-foreground"
                                >
                                    Set a saved servings value on the recipe to
                                    unlock ingredient scaling.
                                </p>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                            >
                                <span class="text-muted-foreground">
                                    Prep time
                                </span>
                                <span>
                                    {{
                                        recipe.prep_minutes !== null
                                            ? `${recipe.prep_minutes} min`
                                            : 'Not set'
                                    }}
                                </span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                            >
                                <span class="text-muted-foreground">
                                    Cook time
                                </span>
                                <span>
                                    {{
                                        recipe.cook_minutes !== null
                                            ? `${recipe.cook_minutes} min`
                                            : 'Not set'
                                    }}
                                </span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                            >
                                <span class="text-muted-foreground">
                                    Total time
                                </span>
                                <span>
                                    {{
                                        totalMinutes() !== null
                                            ? `${totalMinutes()} min`
                                            : 'Not set'
                                    }}
                                </span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                            >
                                <span class="text-muted-foreground"
                                    >Updated</span
                                >
                                <span>{{ formatDate(recipe.updated_at) }}</span>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4 last:border-b-0"
                            >
                                <span class="text-muted-foreground"
                                    >Created</span
                                >
                                <span>{{ formatDate(recipe.created_at) }}</span>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Cookbooks</CardTitle>
                            <CardDescription>
                                Where this recipe currently lives.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div
                                v-if="recipe.cookbooks.length === 0"
                                class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                            >
                                This recipe is not in any cookbook yet.
                                <Link
                                    :href="CookbookController.index()"
                                    class="font-medium text-primary underline underline-offset-4"
                                >
                                    Open cookbooks
                                </Link>
                                or edit the recipe to add it to one.
                            </div>

                            <div v-else class="flex flex-wrap gap-2">
                                <span
                                    v-for="cookbook in recipe.cookbooks"
                                    :key="cookbook.id"
                                    class="rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                                >
                                    {{ cookbook.name }}
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="grid gap-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>Ingredients</CardTitle>
                            <CardDescription>
                                {{ recipe.ingredients.length }} total
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul class="space-y-3">
                                <li
                                    v-for="ingredient in scaledIngredients"
                                    :key="ingredient.id"
                                    class="rounded-lg border px-4 py-3"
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
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ ingredient.notes }}
                                    </p>
                                </li>
                            </ul>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Method</CardTitle>
                            <CardDescription>
                                {{ recipe.steps.length }} steps
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ol class="space-y-4">
                                <li
                                    v-for="step in recipe.steps"
                                    :key="step.id"
                                    class="grid gap-2 rounded-lg border px-4 py-3"
                                >
                                    <span
                                        class="text-xs font-medium tracking-[0.2em] text-muted-foreground uppercase"
                                    >
                                        Step {{ step.position }}
                                    </span>
                                    <p class="text-sm leading-6">
                                        {{ step.instruction }}
                                    </p>
                                </li>
                            </ol>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
