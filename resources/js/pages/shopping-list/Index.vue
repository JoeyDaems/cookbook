<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import KitchenController from '@/actions/App/Http/Controllers/Settings/KitchenController';
import ShoppingListController from '@/actions/App/Http/Controllers/ShoppingListController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { parseIngredientLine } from '@/lib/ingredient-line';
import { buildShoppingList, splitOffStaples } from '@/lib/shopping-list';
import type { ShoppingListLine, ShoppingListRow } from '@/lib/shopping-list';

type Props = {
    items: ShoppingListRow[];
    /** Things the user always has, left off unless they ask for them. */
    staples: string[];
};

const props = defineProps<Props>();

const staplesSplit = computed(() =>
    splitOffStaples(props.items, props.staples),
);
const aisles = computed(() => buildShoppingList(staplesSplit.value.kept));
const skippedStaples = computed(() =>
    buildShoppingList(staplesSplit.value.skipped).flatMap(
        (aisle) => aisle.lines,
    ),
);
const lines = computed(() => aisles.value.flatMap((aisle) => aisle.lines));
const linesLeft = computed(
    () => lines.value.filter((line) => !line.isChecked).length,
);
const hasTicked = computed(() => props.items.some((item) => item.is_checked));

// The recipes on the list, each shown once with the servings it was added for.
const recipes = computed(() => {
    const seen = new Map<
        number,
        { id: number; title: string; servings: number | null }
    >();

    for (const item of props.items) {
        if (item.recipe && !seen.has(item.recipe.id)) {
            seen.set(item.recipe.id, {
                ...item.recipe,
                servings: item.servings,
            });
        }
    }

    return [...seen.values()];
});

const addForm = useForm({ line: '' });

// The server validates the parsed fields, so errors come back as `name`.
const addError = computed(
    () => (addForm.errors as Record<string, string | undefined>).name,
);

// "2 lemons" is stored as amount 2, name lemons, so it merges with recipes.
function addItem(): void {
    const { amount, unit, name, notes } = parseIngredientLine(addForm.line);
    const action = ShoppingListController.addItem();

    addForm
        .transform(() => ({
            amount,
            unit,
            name: [name, notes].filter(Boolean).join(', '),
        }))
        .submit(action.method, action.url, {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
}

function toggle(line: ShoppingListLine): void {
    const action = ShoppingListController.check();
    const isChecked = !line.isChecked;

    router.visit(action.url, {
        method: action.method,
        data: { ids: line.ids, is_checked: isChecked },
        preserveScroll: true,
        optimistic: (current) => ({
            items: (current.items as ShoppingListRow[]).map((item) =>
                line.ids.includes(item.id)
                    ? { ...item, is_checked: isChecked }
                    : item,
            ),
        }),
    });
}

function removeRecipe(recipeId: number): void {
    const action = ShoppingListController.removeRecipe(recipeId);

    router.visit(action.url, {
        method: action.method,
        preserveScroll: true,
        optimistic: (current) => ({
            items: (current.items as ShoppingListRow[]).filter(
                (item) => item.recipe?.id !== recipeId,
            ),
        }),
    });
}

function keepStaples(): void {
    const action = ShoppingListController.keepStaples();
    const ids = staplesSplit.value.skipped.map((item) => item.id);

    router.visit(action.url, {
        method: action.method,
        data: { ids },
        preserveScroll: true,
        optimistic: (current) => ({
            items: (current.items as ShoppingListRow[]).map((item) =>
                ids.includes(item.id) ? { ...item, keep_staple: true } : item,
            ),
        }),
    });
}

function clearTicked(): void {
    const action = ShoppingListController.clearChecked();

    router.visit(action.url, {
        method: action.method,
        preserveScroll: true,
        optimistic: (current) => ({
            items: (current.items as ShoppingListRow[]).filter(
                (item) => !item.is_checked,
            ),
        }),
    });
}
</script>

<template>
    <Head title="Shopping list" />

    <AppLayout>
        <div class="page-enter mx-auto w-full max-w-2xl px-4 pb-24 sm:px-8">
            <div
                class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2 pt-14 pb-8 sm:pt-18"
            >
                <h1
                    class="font-display text-[3.5rem] leading-[0.95] tracking-[-0.02em] sm:text-7xl"
                >
                    Shopping list
                </h1>
                <p
                    v-if="lines.length"
                    aria-live="polite"
                    class="pb-2 text-muted-foreground"
                >
                    {{
                        linesLeft === 0
                            ? 'All done — enjoy!'
                            : `${linesLeft} of ${lines.length} left`
                    }}
                </p>
            </div>

            <div
                v-if="recipes.length"
                class="mb-6 flex flex-wrap items-center gap-2"
            >
                <span class="mr-1 text-sm text-muted-foreground">For</span>
                <span
                    v-for="recipe in recipes"
                    :key="recipe.id"
                    class="flex h-9 items-center gap-1 rounded-full bg-secondary pr-1 pl-3.5 text-sm font-medium text-secondary-foreground"
                >
                    <Link
                        :href="RecipeController.show(recipe.id)"
                        class="hover:underline"
                    >
                        {{ recipe.title }}
                    </Link>
                    <span v-if="recipe.servings" class="opacity-70">
                        · for {{ recipe.servings }}
                    </span>
                    <button
                        type="button"
                        :aria-label="`Remove ${recipe.title} from the list`"
                        class="grid size-7 place-items-center rounded-full hover:bg-foreground/10"
                        @click="removeRecipe(recipe.id)"
                    >
                        <X class="size-4" />
                    </button>
                </span>
            </div>

            <form class="flex gap-2" @submit.prevent="addItem">
                <label for="add-item" class="sr-only">Add an item</label>
                <Input
                    id="add-item"
                    v-model="addForm.line"
                    autocomplete="off"
                    placeholder="Add anything — “oat milk”, “2 lemons”…"
                    class="h-12 flex-1 text-base"
                />
                <Button
                    type="submit"
                    variant="ink"
                    class="h-12"
                    :disabled="addForm.processing || !addForm.line.trim()"
                >
                    <Plus />
                    Add
                </Button>
            </form>
            <InputError :message="addError" class="mt-2" />

            <template v-if="lines.length">
                <section
                    v-for="aisle in aisles"
                    :key="aisle.name"
                    :aria-labelledby="`aisle-${aisle.name}`"
                    class="mt-10"
                >
                    <h2
                        :id="`aisle-${aisle.name}`"
                        class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                    >
                        {{ aisle.name }}
                    </h2>
                    <ul class="mt-2">
                        <li
                            v-for="line in aisle.lines"
                            :key="line.key"
                            class="border-b border-border last:border-b-0"
                        >
                            <button
                                type="button"
                                :aria-pressed="line.isChecked"
                                class="flex w-full items-start gap-4 py-3.5 text-left outline-none focus-visible:bg-accent"
                                @click="toggle(line)"
                            >
                                <span
                                    class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full border-[1.5px] transition-colors"
                                    :class="
                                        line.isChecked
                                            ? 'border-herb bg-herb text-herb-foreground'
                                            : 'border-input'
                                    "
                                >
                                    <Check
                                        v-if="line.isChecked"
                                        class="size-4"
                                    />
                                </span>
                                <span
                                    class="min-w-0 transition-opacity"
                                    :class="
                                        line.isChecked &&
                                        'line-through opacity-45'
                                    "
                                >
                                    <span class="block text-lg">
                                        <strong
                                            v-if="line.quantity"
                                            class="font-semibold"
                                        >
                                            {{ line.quantity }}
                                        </strong>
                                        {{ line.name }}
                                    </span>
                                    <span
                                        v-if="line.sources.length"
                                        class="block text-sm text-muted-foreground"
                                    >
                                        {{ line.sources.join(' + ') }}
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </section>
            </template>

            <div
                v-else
                class="mt-10 rounded-3xl border border-dashed border-input px-6 py-14 text-center"
            >
                <p class="font-display text-3xl">Nothing to buy yet.</p>
                <p class="mt-2 text-muted-foreground">
                    Add a recipe from its page, or type anything above.
                </p>
                <Button as-child variant="outline" class="mt-5">
                    <Link :href="RecipeController.index()">
                        Browse your recipes
                    </Link>
                </Button>
            </div>

            <div
                v-if="skippedStaples.length"
                class="mt-10 flex flex-wrap items-center gap-4 rounded-[1.25rem] bg-secondary px-6 py-5"
            >
                <p class="min-w-0 flex-[1_1_16rem]">
                    <strong class="font-semibold">
                        Skipped {{ skippedStaples.length }}
                        {{ skippedStaples.length === 1 ? 'staple' : 'staples' }}
                    </strong>
                    <span class="text-muted-foreground">
                        —
                        {{
                            skippedStaples.map((line) => line.name).join(', ')
                        }}. You said you always have these.
                        <Link
                            :href="KitchenController.edit()"
                            class="font-medium text-foreground underline underline-offset-4"
                        >
                            Change
                        </Link>
                    </span>
                </p>
                <Button variant="outline" @click="keepStaples">
                    Add them anyway
                </Button>
            </div>

            <Button
                v-if="hasTicked"
                variant="outline"
                class="mt-10"
                @click="clearTicked"
            >
                Clear ticked items
            </Button>
        </div>
    </AppLayout>
</template>
