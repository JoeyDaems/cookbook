<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Play, Plus, Search } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import RecipePhoto from '@/components/recipes/RecipePhoto.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { loadCookProgress } from '@/lib/cook-progress';
import type { CookProgress } from '@/lib/cook-progress';
import { filterRecipes, totalRecipeMinutes } from '@/lib/library-filters';
import type { LibrarySort } from '@/lib/library-filters';
import { formatDuration } from '@/lib/recipe-steps';
import { pluralize } from '@/lib/utils';
import type { RecipeListItem } from '@/types';

type Props = {
    recipes: RecipeListItem[];
};

const props = defineProps<Props>();

/** One chip is active at a time; a number means "in this cookbook". */
type LibraryFilter = 'all' | 'quick' | 'drafts' | number;

const QUICK_MINUTES = 30;
const query = ref('');
const activeFilter = ref<LibraryFilter>('all');
const sort = ref<LibrarySort>('recent');

const filteredRecipes = computed(() =>
    filterRecipes(props.recipes, {
        query: query.value,
        status: activeFilter.value === 'drafts' ? 'draft' : 'all',
        visibility: 'all',
        sort: sort.value,
        maxMinutes: activeFilter.value === 'quick' ? QUICK_MINUTES : null,
        cookbookId:
            typeof activeFilter.value === 'number' ? activeFilter.value : null,
    }),
);

const draftCount = computed(
    () => props.recipes.filter((recipe) => recipe.status === 'draft').length,
);

// The cookbooks you use most become filter chips.
const cookbookChips = computed(() => {
    const counts = new Map<
        number,
        { id: number; name: string; count: number }
    >();

    for (const recipe of props.recipes) {
        for (const cookbook of recipe.cookbooks) {
            const chip = counts.get(cookbook.id) ?? { ...cookbook, count: 0 };
            chip.count++;
            counts.set(cookbook.id, chip);
        }
    }

    return [...counts.values()].sort((a, b) => b.count - a.count).slice(0, 4);
});

const chips = computed<Array<{ value: LibraryFilter; label: string }>>(() => [
    { value: 'all', label: 'All recipes' },
    { value: 'quick', label: `Under ${QUICK_MINUTES} min` },
    ...cookbookChips.value.map((cookbook) => ({
        value: cookbook.id,
        label: cookbook.name,
    })),
    ...(draftCount.value > 0
        ? [{ value: 'drafts' as const, label: `Drafts · ${draftCount.value}` }]
        : []),
]);

function recipeMeta(recipe: RecipeListItem): string {
    const minutes = totalRecipeMinutes(recipe);

    return [
        minutes !== null && minutes > 0 ? formatDuration(minutes * 60) : null,
        recipe.servings ? `Serves ${recipe.servings}` : null,
        recipe.cookbooks[0]?.name,
    ]
        .filter(Boolean)
        .join(' · ');
}

function clearFilters(): void {
    query.value = '';
    activeFilter.value = 'all';
}

// Read on the client only: progress lives in this device's storage.
const cookProgress = ref<CookProgress | null>(null);
const recipeInProgress = computed(() =>
    props.recipes.find((recipe) => recipe.id === cookProgress.value?.recipeId),
);

onMounted(() => {
    cookProgress.value = loadCookProgress();
});
</script>

<template>
    <Head title="Recipes" />

    <AppLayout>
        <div class="page-enter px-4 pb-24 sm:px-8">
            <section
                class="flex flex-wrap items-end gap-x-12 gap-y-10 border-b border-border pt-14 pb-12 sm:pt-18"
            >
                <div class="min-w-0 flex-[999_1_32rem]">
                    <h1
                        class="font-display text-[3.5rem] leading-[0.95] tracking-[-0.02em] sm:text-7xl lg:text-[5.25rem]"
                    >
                        What are we <em>cooking</em> today?
                    </h1>

                    <div v-if="recipes.length" class="mt-9 max-w-xl">
                        <label
                            for="recipe-search"
                            class="mb-2 block text-sm font-medium text-muted-foreground"
                        >
                            Search your recipes
                        </label>
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="recipe-search"
                                v-model="query"
                                type="search"
                                placeholder="A dish, a description, a cookbook…"
                                class="h-14 rounded-2xl pl-12 text-base shadow-[0_12px_32px_-24px_rgb(40_30_10/0.35)]"
                            />
                        </div>
                    </div>
                    <div v-else class="mt-9 max-w-md">
                        <p class="text-lg text-muted-foreground">
                            Save the first dish you love making. You can polish
                            it the next time you cook it.
                        </p>
                        <Button as-child size="lg" variant="ink" class="mt-6">
                            <Link :href="RecipeController.create()">
                                <Plus />
                                Add your first recipe
                            </Link>
                        </Button>
                    </div>
                </div>

                <aside
                    v-if="recipeInProgress && cookProgress"
                    aria-label="Continue cooking"
                    class="flex flex-[1_1_20rem] flex-col gap-4 rounded-3xl border border-border bg-card p-5"
                >
                    <div class="flex items-center gap-4">
                        <RecipePhoto
                            :image="recipeInProgress.primary_image"
                            :seed="recipeInProgress.id"
                            use-thumbnail
                            class="size-22 shrink-0 rounded-2xl"
                        />
                        <div class="min-w-0">
                            <p
                                class="text-xs font-semibold tracking-[0.08em] text-primary uppercase"
                            >
                                Still cooking
                            </p>
                            <p
                                class="mt-0.5 line-clamp-2 font-display text-2xl leading-tight"
                            >
                                {{ recipeInProgress.title }}
                            </p>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground">
                            Step {{ cookProgress.stepIndex + 1 }} of
                            {{ cookProgress.stepCount }}
                        </p>
                        <div
                            class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: `${((cookProgress.stepIndex + 1) / cookProgress.stepCount) * 100}%`,
                                }"
                            />
                        </div>
                    </div>
                    <Button as-child>
                        <Link
                            :href="RecipeController.cook(recipeInProgress.id)"
                        >
                            <Play class="fill-current" />
                            Resume cooking
                        </Link>
                    </Button>
                </aside>
            </section>

            <section v-if="recipes.length" aria-labelledby="library-heading">
                <h2 id="library-heading" class="sr-only">Your recipes</h2>

                <div
                    class="flex flex-wrap items-center justify-between gap-4 pt-10"
                >
                    <div
                        role="group"
                        aria-label="Filter recipes"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            v-for="chip in chips"
                            :key="chip.value"
                            type="button"
                            :aria-pressed="activeFilter === chip.value"
                            class="h-10 rounded-full border px-4 font-medium transition-colors"
                            :class="
                                activeFilter === chip.value
                                    ? 'border-foreground bg-foreground text-background'
                                    : 'border-input hover:bg-accent'
                            "
                            @click="activeFilter = chip.value"
                        >
                            {{ chip.label }}
                        </button>
                    </div>
                    <label
                        class="flex items-center gap-2 text-muted-foreground"
                    >
                        <span class="sr-only">Sort recipes</span>
                        <select
                            v-model="sort"
                            class="h-10 cursor-pointer rounded-xl bg-transparent px-2 font-medium outline-none hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/30"
                        >
                            <option value="recent">Recently updated</option>
                            <option value="title">A to Z</option>
                        </select>
                    </label>
                </div>

                <p class="sr-only" aria-live="polite">
                    {{ pluralize(filteredRecipes.length, 'recipe') }} shown
                </p>

                <div
                    v-if="filteredRecipes.length"
                    class="mt-8 grid grid-cols-[repeat(auto-fill,minmax(15rem,1fr))] gap-x-7 gap-y-11"
                >
                    <Link
                        v-for="recipe in filteredRecipes"
                        :key="recipe.id"
                        :href="RecipeController.show(recipe.id)"
                        class="group flex flex-col gap-3.5 rounded-2xl outline-none focus-visible:ring-3 focus-visible:ring-ring/30"
                    >
                        <div class="relative">
                            <RecipePhoto
                                :image="recipe.primary_image"
                                :seed="recipe.id"
                                use-thumbnail
                                class="aspect-[4/3] rounded-2xl transition-transform duration-300 group-hover:scale-[1.015]"
                            />
                            <span
                                v-if="recipe.status === 'draft'"
                                class="absolute top-3 left-3 rounded-full bg-card px-2.5 py-0.5 text-xs font-semibold text-muted-foreground"
                            >
                                Draft
                            </span>
                        </div>
                        <div>
                            <h3
                                class="font-display text-[1.625rem] leading-[1.08] transition-colors group-hover:text-primary"
                            >
                                {{ recipe.title }}
                            </h3>
                            <p
                                v-if="recipeMeta(recipe)"
                                class="mt-2 text-sm text-muted-foreground"
                            >
                                {{ recipeMeta(recipe) }}
                            </p>
                        </div>
                    </Link>
                </div>

                <div
                    v-else
                    class="mt-8 grid min-h-72 place-items-center rounded-3xl border border-dashed border-input px-6 text-center"
                >
                    <div>
                        <p class="font-display text-3xl">
                            Nothing matches that.
                        </p>
                        <p class="mt-2 text-muted-foreground">
                            Try another word, or look through everything.
                        </p>
                        <Button
                            variant="outline"
                            class="mt-5"
                            @click="clearFilters"
                        >
                            Show all recipes
                        </Button>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
