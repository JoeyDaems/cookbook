<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, ChevronLeft, Plus, Search, X } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import InputError from '@/components/InputError.vue';
import RecipePhoto from '@/components/recipes/RecipePhoto.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    filterCookbookRecipes,
    totalRecipeMinutes,
} from '@/lib/library-filters';
import { formatDuration } from '@/lib/recipe-steps';
import { pluralize } from '@/lib/utils';
import type { Cookbook, CookbookRecipeListItem } from '@/types';

type Props = {
    cookbook: Cookbook;
    availableRecipes: CookbookRecipeListItem[];
};

const props = defineProps<Props>();

const recipeIds = computed(() =>
    props.cookbook.recipes.map((recipe) => recipe.id),
);

/** Saves the cookbook with a new set of recipes, staying on this page. */
function saveRecipes(ids: number[], onSuccess?: () => void): void {
    const action = CookbookController.update(props.cookbook.id);

    router.visit(action.url, {
        method: action.method,
        data: {
            name: props.cookbook.name,
            recipe_ids: [...new Set(ids)].sort((left, right) => left - right),
        },
        preserveScroll: true,
        onSuccess,
    });
}

function removeRecipe(id: number): void {
    saveRecipes(recipeIds.value.filter((recipeId) => recipeId !== id));
}

// Rename in place: the title becomes an input.
const isRenaming = ref(false);
const nameInput = ref<InstanceType<typeof Input> | null>(null);
const renameForm = useForm({ name: props.cookbook.name });

function startRenaming(): void {
    renameForm.name = props.cookbook.name;
    renameForm.clearErrors();
    isRenaming.value = true;
    void nextTick(() =>
        (nameInput.value?.$el as HTMLInputElement | undefined)?.select(),
    );
}

function rename(): void {
    const action = CookbookController.update(props.cookbook.id);

    renameForm
        .transform((data) => ({
            name: data.name.trim(),
            recipe_ids: recipeIds.value,
        }))
        .submit(action.method, action.url, {
            preserveScroll: true,
            onSuccess: () => (isRenaming.value = false),
        });
}

// The "Add recipes" panel opens by itself while the cookbook is empty.
const isAdding = ref(
    props.cookbook.recipes.length === 0 && props.availableRecipes.length > 0,
);
const pickerQuery = ref('');
const picked = ref<number[]>([]);

const candidates = computed(() =>
    filterCookbookRecipes(
        props.availableRecipes.filter(
            (recipe) => !recipeIds.value.includes(recipe.id),
        ),
        { query: pickerQuery.value, status: 'all', sort: 'recent' },
    ),
);

const hasCandidates = computed(
    () => props.availableRecipes.length > recipeIds.value.length,
);

function addPicked(): void {
    saveRecipes([...recipeIds.value, ...picked.value], () => {
        picked.value = [];
        pickerQuery.value = '';
    });
}

function destroyCookbook(): void {
    if (
        !window.confirm(
            `Delete "${props.cookbook.name}"? The recipes in it stay in your library.`,
        )
    ) {
        return;
    }

    const action = CookbookController.destroy(props.cookbook.id);

    router.visit(action.url, { method: action.method });
}

function recipeMeta(recipe: CookbookRecipeListItem): string {
    const minutes = totalRecipeMinutes(recipe);

    return [
        minutes ? formatDuration(minutes * 60) : null,
        recipe.servings ? `Serves ${recipe.servings}` : null,
        recipe.status === 'draft' ? 'Draft' : null,
    ]
        .filter(Boolean)
        .join(' · ');
}
</script>

<template>
    <Head :title="cookbook.name" />

    <AppLayout>
        <div class="page-enter px-4 pb-24 sm:px-8">
            <section
                class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6 border-b border-border pt-10 pb-10 sm:pt-12"
            >
                <div class="min-w-0 flex-[1_1_28rem]">
                    <Link
                        :href="CookbookController.index()"
                        class="-ml-1 inline-flex items-center gap-1 font-medium text-muted-foreground hover:text-foreground"
                    >
                        <ChevronLeft class="size-5" />
                        All cookbooks
                    </Link>

                    <form
                        v-if="isRenaming"
                        class="mt-4 flex flex-wrap items-center gap-3"
                        @submit.prevent="rename"
                    >
                        <label for="cookbook-name" class="sr-only">
                            Cookbook name
                        </label>
                        <Input
                            id="cookbook-name"
                            ref="nameInput"
                            v-model="renameForm.name"
                            class="h-16 max-w-xl flex-1 font-display text-4xl sm:text-5xl"
                            @keydown.esc="isRenaming = false"
                        />
                        <Button
                            type="submit"
                            variant="ink"
                            :disabled="renameForm.processing"
                        >
                            <Check />
                            Save
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="isRenaming = false"
                        >
                            Cancel
                        </Button>
                        <InputError
                            :message="renameForm.errors.name"
                            class="w-full"
                        />
                    </form>
                    <h1
                        v-else
                        class="mt-4 font-display text-[3.25rem] leading-[0.95] tracking-[-0.02em] sm:text-7xl"
                    >
                        {{ cookbook.name }}
                    </h1>

                    <p class="mt-4 text-lg text-muted-foreground">
                        {{ pluralize(cookbook.recipes.length, 'recipe') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button
                        variant="ghost"
                        class="text-muted-foreground hover:text-destructive"
                        @click="destroyCookbook"
                    >
                        Delete
                    </Button>
                    <Button
                        v-if="!isRenaming"
                        variant="outline"
                        @click="startRenaming"
                    >
                        Rename
                    </Button>
                    <Button
                        variant="ink"
                        :aria-expanded="isAdding"
                        aria-controls="add-recipes"
                        @click="isAdding = !isAdding"
                    >
                        <Plus />
                        Add recipes
                    </Button>
                </div>
            </section>

            <div
                class="grid gap-x-12 gap-y-10 pt-10"
                :class="isAdding && 'lg:grid-cols-[minmax(0,1fr)_22rem]'"
            >
                <section aria-label="Recipes in this cookbook" class="min-w-0">
                    <div
                        v-if="cookbook.recipes.length"
                        class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-x-7 gap-y-11"
                    >
                        <div
                            v-for="recipe in cookbook.recipes"
                            :key="recipe.id"
                            class="group relative"
                        >
                            <Link
                                :href="RecipeController.show(recipe.id)"
                                class="flex flex-col gap-3.5 rounded-2xl outline-none focus-visible:ring-3 focus-visible:ring-ring/30"
                            >
                                <RecipePhoto
                                    :image="recipe.primary_image"
                                    :seed="recipe.id"
                                    use-thumbnail
                                    class="aspect-[4/3] rounded-2xl transition-transform duration-300 group-hover:scale-[1.015]"
                                />
                                <span>
                                    <span
                                        class="block font-display text-[1.625rem] leading-[1.08] transition-colors group-hover:text-primary"
                                    >
                                        {{ recipe.title }}
                                    </span>
                                    <span
                                        v-if="recipeMeta(recipe)"
                                        class="mt-2 block text-sm text-muted-foreground"
                                    >
                                        {{ recipeMeta(recipe) }}
                                    </span>
                                </span>
                            </Link>
                            <Button
                                variant="secondary"
                                size="icon-sm"
                                class="absolute top-3 right-3 bg-card/90 opacity-100 backdrop-blur group-focus-within:opacity-100 group-hover:opacity-100 md:opacity-0"
                                :aria-label="`Remove ${recipe.title} from this cookbook`"
                                @click="removeRecipe(recipe.id)"
                            >
                                <X />
                            </Button>
                        </div>
                    </div>

                    <div
                        v-else
                        class="grid min-h-72 place-items-center rounded-3xl border border-dashed border-input px-6 text-center"
                    >
                        <div>
                            <p class="font-display text-3xl">
                                Nothing on this shelf yet.
                            </p>
                            <p class="mt-2 text-muted-foreground">
                                {{
                                    availableRecipes.length
                                        ? 'Pick a few recipes that belong together.'
                                        : 'Save a recipe first, then file it here.'
                                }}
                            </p>
                            <Button
                                v-if="!availableRecipes.length"
                                as-child
                                variant="outline"
                                class="mt-5"
                            >
                                <Link :href="RecipeController.create()">
                                    Add a recipe
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                <aside
                    v-if="isAdding"
                    id="add-recipes"
                    aria-labelledby="add-recipes-heading"
                    class="flex h-fit flex-col gap-4 rounded-3xl border border-border bg-card p-5 lg:sticky lg:top-24"
                >
                    <div class="flex items-center justify-between">
                        <h2
                            id="add-recipes-heading"
                            class="font-display text-[1.75rem]"
                        >
                            Add recipes
                        </h2>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label="Close"
                            @click="isAdding = false"
                        >
                            <X />
                        </Button>
                    </div>

                    <template v-if="hasCandidates">
                        <div class="relative">
                            <label for="recipe-picker-search" class="sr-only">
                                Search your recipes
                            </label>
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="recipe-picker-search"
                                v-model="pickerQuery"
                                type="search"
                                placeholder="Search your recipes"
                                class="pl-10"
                            />
                        </div>

                        <ul
                            class="-mx-2 flex max-h-[26rem] flex-col overflow-y-auto"
                        >
                            <li v-for="recipe in candidates" :key="recipe.id">
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-xl p-2 hover:bg-accent has-focus-visible:ring-3 has-focus-visible:ring-ring/30"
                                >
                                    <input
                                        v-model="picked"
                                        type="checkbox"
                                        :value="recipe.id"
                                        class="size-4.5 shrink-0 accent-foreground"
                                    />
                                    <RecipePhoto
                                        :image="recipe.primary_image"
                                        :seed="recipe.id"
                                        use-thumbnail
                                        class="size-12 shrink-0 rounded-xl"
                                    />
                                    <span class="min-w-0">
                                        <span
                                            class="block truncate font-medium"
                                        >
                                            {{ recipe.title }}
                                        </span>
                                        <span
                                            v-if="recipeMeta(recipe)"
                                            class="block text-sm text-muted-foreground"
                                        >
                                            {{ recipeMeta(recipe) }}
                                        </span>
                                    </span>
                                </label>
                            </li>
                            <li
                                v-if="!candidates.length"
                                class="px-2 py-6 text-center text-sm text-muted-foreground"
                            >
                                Nothing matches that.
                            </li>
                        </ul>

                        <Button :disabled="!picked.length" @click="addPicked">
                            {{
                                picked.length
                                    ? `Add ${pluralize(picked.length, 'recipe')} to ${cookbook.name}`
                                    : 'Pick recipes to add'
                            }}
                        </Button>
                    </template>

                    <p
                        v-else-if="!availableRecipes.length"
                        class="text-muted-foreground"
                    >
                        Your library is empty.
                        <Link
                            :href="RecipeController.create()"
                            class="font-medium text-foreground underline underline-offset-4"
                        >
                            Add your first recipe
                        </Link>
                    </p>
                    <p v-else class="text-muted-foreground">
                        Every recipe you have is already in here.
                        <Link
                            :href="RecipeController.create()"
                            class="font-medium text-foreground underline underline-offset-4"
                        >
                            Add a new one
                        </Link>
                    </p>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
