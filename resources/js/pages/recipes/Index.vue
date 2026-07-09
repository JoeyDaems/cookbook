<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { filterRecipes } from '@/lib/library-filters';
import type { LibrarySort } from '@/lib/library-filters';
import type {
    BreadcrumbItem,
    RecipeListItem,
    RecipeStatus,
    RecipeVisibility,
} from '@/types';

type Props = {
    recipes: RecipeListItem[];
};

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
    },
];

const query = ref('');
const status = ref<'all' | RecipeStatus>('all');
const visibility = ref<'all' | RecipeVisibility>('all');
const sort = ref<LibrarySort>('recent');

const filteredRecipes = computed(() =>
    filterRecipes(props.recipes, {
        query: query.value,
        status: status.value,
        visibility: visibility.value,
        sort: sort.value,
    }),
);

const publishedCount = computed(
    () =>
        props.recipes.filter((recipe) => recipe.status === 'published').length,
);

const privateCount = computed(
    () =>
        props.recipes.filter((recipe) => recipe.visibility === 'private')
            .length,
);

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function totalMinutes(recipe: RecipeListItem): number | null {
    if (recipe.prep_minutes === null && recipe.cook_minutes === null) {
        return null;
    }

    return (recipe.prep_minutes ?? 0) + (recipe.cook_minutes ?? 0);
}
</script>

<template>
    <Head title="Recipes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="grid gap-4 rounded-[2rem] border border-border/70 bg-background/75 p-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-end"
            >
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p
                            class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                        >
                            Recipe library
                        </p>
                        <div class="space-y-2">
                            <h1 class="text-3xl font-semibold tracking-tight">
                                Recipes
                            </h1>
                            <p
                                class="max-w-2xl text-sm leading-6 text-muted-foreground"
                            >
                                Keep drafts, published dishes, and cookbook
                                placement visible without opening every recipe.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3 text-sm">
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ recipes.length }} total
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ publishedCount }} published
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ privateCount }} private
                        </div>
                    </div>
                </div>

                <Button as-child class="h-11 px-5">
                    <Link :href="RecipeController.create()">New recipe</Link>
                </Button>
            </section>

            <section
                class="grid gap-3 rounded-[1.75rem] border border-border/70 bg-background/70 p-4 lg:grid-cols-[minmax(0,1fr)_11rem_11rem_10rem]"
            >
                <div class="grid gap-2">
                    <label
                        for="recipe-search"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Search
                    </label>
                    <Input
                        id="recipe-search"
                        v-model="query"
                        type="search"
                        placeholder="Search titles, notes, or cookbooks"
                    />
                </div>

                <div class="grid gap-2">
                    <label
                        for="recipe-status"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Status
                    </label>
                    <select
                        id="recipe-status"
                        v-model="status"
                        class="h-9 rounded-full border border-input bg-background/80 px-3 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="all">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                    </select>
                </div>

                <div class="grid gap-2">
                    <label
                        for="recipe-visibility"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Visibility
                    </label>
                    <select
                        id="recipe-visibility"
                        v-model="visibility"
                        class="h-9 rounded-full border border-input bg-background/80 px-3 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="all">All visibility</option>
                        <option value="private">Private</option>
                        <option value="public">Public</option>
                    </select>
                </div>

                <div class="grid gap-2">
                    <label
                        for="recipe-sort"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Sort
                    </label>
                    <select
                        id="recipe-sort"
                        v-model="sort"
                        class="h-9 rounded-full border border-input bg-background/80 px-3 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="recent">Recently updated</option>
                        <option value="title">Title</option>
                    </select>
                </div>
            </section>

            <section
                v-if="recipes.length === 0"
                class="grid gap-4 rounded-[2rem] border border-dashed border-border/80 bg-background/70 p-8 text-left"
            >
                <div class="space-y-2">
                    <h2 class="text-xl font-semibold tracking-tight">
                        No recipes yet
                    </h2>
                    <p class="max-w-xl text-sm leading-6 text-muted-foreground">
                        Start with a draft recipe and build the details as you
                        cook. You can always move it into one or more cookbooks
                        later.
                    </p>
                </div>

                <div>
                    <Button as-child>
                        <Link :href="RecipeController.create()">
                            Create your first recipe
                        </Link>
                    </Button>
                </div>
            </section>

            <section
                v-else-if="filteredRecipes.length === 0"
                class="grid gap-2 rounded-[2rem] border border-dashed border-border/80 bg-background/70 p-8"
            >
                <h2 class="text-xl font-semibold tracking-tight">
                    No recipes match these filters
                </h2>
                <p class="text-sm leading-6 text-muted-foreground">
                    Try a broader search or clear one of the filters to bring
                    recipes back into view.
                </p>
            </section>

            <section
                v-else
                class="overflow-hidden rounded-[2rem] border border-border/70 bg-background/72"
            >
                <article
                    v-for="recipe in filteredRecipes"
                    :key="recipe.id"
                    class="grid gap-4 border-b border-border/60 p-4 transition-colors last:border-b-0 hover:bg-accent/18 md:grid-cols-[10rem_minmax(0,1fr)_auto] md:p-5"
                >
                    <Link
                        :href="RecipeController.show(recipe.id)"
                        class="overflow-hidden rounded-[1.5rem] border border-border/60 bg-card/70"
                    >
                        <div
                            v-if="recipe.primary_image"
                            class="aspect-[4/3] w-full overflow-hidden"
                        >
                            <img
                                :src="recipe.primary_image.thumb_url"
                                :alt="recipe.primary_image.alt"
                                class="h-full w-full object-cover transition-transform duration-300 hover:scale-[1.03]"
                            />
                        </div>
                        <div
                            v-else
                            class="flex aspect-[4/3] items-end bg-[linear-gradient(180deg,color-mix(in_srgb,var(--color-card)_92%,white)_0%,var(--color-card)_100%)] p-4"
                        >
                            <p
                                class="max-w-[10ch] text-sm leading-5 font-medium text-muted-foreground"
                            >
                                {{ recipe.title }}
                            </p>
                        </div>
                    </Link>

                    <div class="min-w-0 space-y-4">
                        <div class="space-y-3">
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
                                <Link
                                    :href="RecipeController.show(recipe.id)"
                                    class="inline-block text-xl font-semibold tracking-tight transition-opacity hover:opacity-80"
                                >
                                    {{ recipe.title }}
                                </Link>
                                <p
                                    class="max-w-3xl text-sm leading-6 text-muted-foreground"
                                >
                                    {{
                                        recipe.description ||
                                        'No description yet. Open the recipe to add notes, flavor cues, or serving context.'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap gap-4 text-sm text-muted-foreground"
                        >
                            <span
                                >{{
                                    recipe.ingredients_count
                                }}
                                ingredients</span
                            >
                            <span>{{ recipe.steps_count }} steps</span>
                            <span v-if="recipe.servings !== null">
                                Serves {{ recipe.servings }}
                            </span>
                            <span v-if="totalMinutes(recipe) !== null">
                                {{ totalMinutes(recipe) }} min total
                            </span>
                            <span
                                >Updated
                                {{ formatDate(recipe.updated_at) }}</span
                            >
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span
                                v-if="recipe.cookbooks.length === 0"
                                class="text-sm text-muted-foreground"
                            >
                                Not in a cookbook yet
                            </span>
                            <span
                                v-for="cookbook in recipe.cookbooks"
                                :key="cookbook.id"
                                class="rounded-full border border-border/60 bg-card/80 px-3 py-1 text-xs font-medium"
                            >
                                {{ cookbook.name }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="flex flex-row gap-2 md:flex-col md:items-end md:justify-between"
                    >
                        <Button as-child>
                            <Link :href="RecipeController.show(recipe.id)">
                                Open
                            </Link>
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="RecipeController.edit(recipe.id)">
                                Edit
                            </Link>
                        </Button>
                    </div>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
