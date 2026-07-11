<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BookMarked,
    ChefHat,
    Clock3,
    Plus,
    Search,
    SlidersHorizontal,
} from 'lucide-vue-next';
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
        <div
            class="page-enter flex flex-1 flex-col px-4 py-8 sm:px-6 lg:px-8 lg:py-12"
        >
            <section
                class="flex flex-col gap-8 border-b border-border/80 pb-9 md:flex-row md:items-end md:justify-between"
            >
                <div class="max-w-3xl space-y-4">
                    <p
                        class="flex items-center gap-2 text-xs font-bold tracking-[0.22em] text-primary uppercase"
                    >
                        <ChefHat class="size-4" />
                        Your kitchen library
                    </p>
                    <div class="space-y-3">
                        <h1
                            class="font-display text-5xl leading-[0.96] font-bold tracking-[-0.05em] sm:text-6xl lg:text-7xl"
                        >
                            What are you cooking?
                        </h1>
                        <p
                            class="max-w-xl text-base leading-7 text-muted-foreground"
                        >
                            Find a favorite, refine a draft, or capture the dish
                            you do not want to forget.
                        </p>
                    </div>
                </div>

                <Button as-child size="lg" class="self-start md:self-auto">
                    <Link :href="RecipeController.create()">
                        <Plus class="size-4" />
                        Add a recipe
                    </Link>
                </Button>
            </section>

            <section
                class="grid gap-4 border-b border-border/80 py-6 lg:grid-cols-[minmax(18rem,1fr)_auto] lg:items-center"
            >
                <div class="relative max-w-xl">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="recipe-search"
                        v-model="query"
                        type="search"
                        placeholder="Search recipes or cookbooks"
                        class="pl-10"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="mr-1 hidden items-center gap-2 text-xs font-bold tracking-[0.14em] text-muted-foreground uppercase sm:flex"
                    >
                        <SlidersHorizontal class="size-3.5" />
                        Filter
                    </span>
                    <select
                        id="recipe-status"
                        v-model="status"
                        aria-label="Filter recipes by status"
                        class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium transition-colors outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                    >
                        <option value="all">All statuses</option>
                        <option value="draft">Drafts</option>
                        <option value="published">Published</option>
                    </select>
                    <select
                        id="recipe-visibility"
                        v-model="visibility"
                        aria-label="Filter recipes by visibility"
                        class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium transition-colors outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                    >
                        <option value="all">All visibility</option>
                        <option value="private">Private</option>
                        <option value="public">Public</option>
                    </select>
                    <select
                        id="recipe-sort"
                        v-model="sort"
                        aria-label="Sort recipes"
                        class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium transition-colors outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                    >
                        <option value="recent">Recently updated</option>
                        <option value="title">Alphabetical</option>
                    </select>
                </div>
            </section>

            <div class="flex items-center justify-between gap-4 py-6">
                <p class="text-sm text-muted-foreground">
                    <span class="font-semibold text-foreground">
                        {{ filteredRecipes.length }}
                    </span>
                    {{ filteredRecipes.length === 1 ? 'recipe' : 'recipes' }}
                    <span v-if="recipes.length" class="hidden sm:inline">
                        · {{ publishedCount }} ready to cook
                    </span>
                </p>
            </div>

            <section
                v-if="recipes.length === 0"
                class="grid min-h-[24rem] place-items-center border-y border-dashed border-border py-16 text-center"
            >
                <div class="max-w-md">
                    <span
                        class="mx-auto mb-6 flex size-14 items-center justify-center rounded-full bg-secondary text-secondary-foreground"
                    >
                        <ChefHat class="size-6" />
                    </span>
                    <h2 class="font-display text-3xl font-bold tracking-tight">
                        Your first recipe starts here
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-muted-foreground">
                        Save the ingredients and method for something you
                        already love making. You can polish it as you cook.
                    </p>
                    <Button as-child class="mt-6">
                        <Link :href="RecipeController.create()">
                            <Plus class="size-4" />
                            Add your first recipe
                        </Link>
                    </Button>
                </div>
            </section>

            <section
                v-else-if="filteredRecipes.length === 0"
                class="grid min-h-[18rem] place-items-center border-y border-dashed border-border py-12 text-center"
            >
                <div class="max-w-md">
                    <h2 class="font-display text-2xl font-bold">
                        Nothing matches those filters
                    </h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Try a broader search or switch one of the filters above.
                    </p>
                </div>
            </section>

            <section
                v-else
                class="stagger-enter grid grid-cols-1 gap-x-5 gap-y-10 sm:grid-cols-2 xl:grid-cols-3"
            >
                <article
                    v-for="recipe in filteredRecipes"
                    :key="recipe.id"
                    class="group min-w-0"
                >
                    <Link
                        :href="RecipeController.show(recipe.id)"
                        class="block focus-visible:rounded-2xl focus-visible:ring-3 focus-visible:ring-ring/25 focus-visible:outline-none"
                    >
                        <div
                            class="relative aspect-[4/3] overflow-hidden rounded-[1.5rem] bg-secondary"
                        >
                            <img
                                v-if="recipe.primary_image"
                                :src="recipe.primary_image.thumb_url"
                                :alt="recipe.primary_image.alt"
                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]"
                            />
                            <div
                                v-else
                                class="absolute inset-0 flex items-end overflow-hidden bg-[linear-gradient(145deg,var(--color-secondary),var(--color-accent))] p-6"
                            >
                                <ChefHat
                                    class="absolute -top-7 -right-5 size-32 rotate-12 text-foreground/6"
                                />
                                <span
                                    class="max-w-[12ch] font-display text-2xl leading-tight font-bold text-secondary-foreground/80"
                                >
                                    {{ recipe.title }}
                                </span>
                            </div>

                            <div class="absolute top-3 left-3 flex gap-2">
                                <span
                                    class="rounded-full px-3 py-1.5 text-[0.65rem] font-bold tracking-[0.12em] uppercase backdrop-blur-md"
                                    :class="
                                        recipe.status === 'published'
                                            ? 'bg-[#f8f3e9]/90 text-[#2a372a]'
                                            : 'bg-[#273127]/88 text-white'
                                    "
                                >
                                    {{
                                        recipe.status === 'published'
                                            ? 'Ready'
                                            : 'Draft'
                                    }}
                                </span>
                            </div>

                            <span
                                class="absolute right-3 bottom-3 flex size-10 translate-y-2 items-center justify-center rounded-full bg-background text-foreground opacity-0 shadow-lg transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100"
                            >
                                <ArrowUpRight class="size-4" />
                            </span>
                        </div>

                        <div class="px-1 pt-5">
                            <div class="flex items-start justify-between gap-4">
                                <h2
                                    class="font-display text-2xl leading-tight font-bold tracking-[-0.025em] transition-colors group-hover:text-primary"
                                >
                                    {{ recipe.title }}
                                </h2>
                                <span
                                    v-if="recipe.visibility === 'private'"
                                    class="mt-1 text-[0.65rem] font-bold tracking-[0.12em] text-muted-foreground uppercase"
                                >
                                    Private
                                </span>
                            </div>

                            <p
                                class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-muted-foreground"
                            >
                                {{
                                    recipe.description ||
                                    'A recipe in progress, ready for your notes.'
                                }}
                            </p>

                            <div
                                class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-muted-foreground"
                            >
                                <span
                                    v-if="totalMinutes(recipe) !== null"
                                    class="flex items-center gap-1.5"
                                >
                                    <Clock3 class="size-3.5" />
                                    {{ totalMinutes(recipe) }} min
                                </span>
                                <span class="flex items-center gap-1.5">
                                    <ChefHat class="size-3.5" />
                                    {{ recipe.steps_count }} steps
                                </span>
                                <span
                                    v-if="recipe.cookbooks.length"
                                    class="flex items-center gap-1.5"
                                >
                                    <BookMarked class="size-3.5" />
                                    {{ recipe.cookbooks[0].name }}
                                    <span v-if="recipe.cookbooks.length > 1">
                                        +{{ recipe.cookbooks.length - 1 }}
                                    </span>
                                </span>
                            </div>
                        </div>
                    </Link>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
