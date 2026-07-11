<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BookOpen,
    ChefHat,
    Pencil,
    Plus,
    Search,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { filterCookbookRecipes } from '@/lib/library-filters';
import type { LibrarySort } from '@/lib/library-filters';
import type { BreadcrumbItem, Cookbook, RecipeStatus } from '@/types';

type Props = {
    cookbook: Cookbook;
};

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
    },
    {
        title: props.cookbook.name,
        href: CookbookController.show(props.cookbook.id),
    },
];

const query = ref('');
const status = ref<'all' | RecipeStatus>('all');
const sort = ref<LibrarySort>('recent');

const filteredRecipes = computed(() =>
    filterCookbookRecipes(props.cookbook.recipes, {
        query: query.value,
        status: status.value,
        sort: sort.value,
    }),
);

function destroyCookbook(): void {
    if (!window.confirm(`Delete "${props.cookbook.name}"?`)) {
        return;
    }

    const action = CookbookController.destroy(props.cookbook.id);

    router.visit(action.url, {
        method: action.method,
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}
</script>

<template>
    <Head :title="cookbook.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="page-enter flex flex-1 flex-col px-4 py-6 sm:px-6 lg:px-8 lg:py-10"
        >
            <section
                class="relative overflow-hidden rounded-[2rem] bg-[#273227] px-7 py-10 text-white sm:px-10 lg:px-14 lg:py-14"
            >
                <BookOpen
                    class="absolute -right-8 -bottom-12 size-72 -rotate-6 text-white/6"
                />
                <div
                    class="absolute top-0 right-0 size-80 rounded-full bg-[#bd492f]/18 blur-3xl"
                />

                <div
                    class="relative z-10 flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between"
                >
                    <div class="max-w-4xl">
                        <p
                            class="text-xs font-bold tracking-[0.22em] text-[#f08b6f] uppercase"
                        >
                            Personal cookbook
                        </p>
                        <h1
                            class="mt-5 font-display text-5xl leading-[0.95] font-bold tracking-[-0.055em] sm:text-6xl lg:text-7xl"
                        >
                            {{ cookbook.name }}
                        </h1>
                        <p
                            class="mt-6 max-w-xl text-sm leading-7 text-white/65"
                        >
                            A collection of {{ cookbook.recipes.length }}
                            {{
                                cookbook.recipes.length === 1
                                    ? 'recipe'
                                    : 'recipes'
                            }}, gathered for the way you actually cook.
                        </p>

                        <div
                            class="mt-8 flex flex-wrap gap-x-7 gap-y-3 text-xs text-white/60"
                        >
                            <span>
                                {{ cookbook.recipes.length }}
                                {{
                                    cookbook.recipes.length === 1
                                        ? 'recipe'
                                        : 'recipes'
                                }}
                            </span>
                            <span
                                >Updated
                                {{ formatDate(cookbook.updated_at) }}</span
                            >
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <Button
                            variant="secondary"
                            as-child
                            class="border-white/10 bg-white text-[#20281f] hover:bg-white/90"
                        >
                            <Link :href="CookbookController.edit(cookbook.id)">
                                <Pencil class="size-4" />
                                Edit cookbook
                            </Link>
                        </Button>
                        <Button
                            variant="ghost"
                            class="text-white hover:bg-white/10 hover:text-white"
                            @click="destroyCookbook"
                        >
                            <Trash2 class="size-4" />
                            Delete
                        </Button>
                    </div>
                </div>
            </section>

            <section
                class="mt-8 flex flex-col gap-4 border-b border-border/80 pb-6 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="relative w-full max-w-xl">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="cookbook-recipe-search"
                        v-model="query"
                        type="search"
                        placeholder="Search this cookbook"
                        class="pl-10"
                    />
                </div>

                <div class="flex flex-wrap gap-2">
                    <select
                        id="cookbook-recipe-status"
                        v-model="status"
                        aria-label="Filter by status"
                        class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                    >
                        <option value="all">All statuses</option>
                        <option value="draft">Drafts</option>
                        <option value="published">Ready to cook</option>
                    </select>
                    <select
                        id="cookbook-recipe-sort"
                        v-model="sort"
                        aria-label="Sort recipes"
                        class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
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
                </p>
                <Button variant="outline" as-child size="sm">
                    <Link :href="CookbookController.edit(cookbook.id)">
                        <Plus class="size-3.5" />
                        Add recipes
                    </Link>
                </Button>
            </div>

            <section
                v-if="cookbook.recipes.length === 0"
                class="grid min-h-[22rem] place-items-center border-y border-dashed border-border py-14 text-center"
            >
                <div class="max-w-md">
                    <span
                        class="mx-auto mb-6 flex size-14 items-center justify-center rounded-full bg-secondary"
                    >
                        <BookOpen class="size-6" />
                    </span>
                    <h2 class="font-display text-3xl font-bold">
                        This cookbook is ready to fill
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-muted-foreground">
                        Add recipes from your library to turn this into a useful
                        collection for the next time you cook.
                    </p>
                    <Button as-child class="mt-6">
                        <Link :href="CookbookController.edit(cookbook.id)">
                            <Plus class="size-4" />
                            Add recipes
                        </Link>
                    </Button>
                </div>
            </section>

            <section
                v-else-if="filteredRecipes.length === 0"
                class="grid min-h-[18rem] place-items-center border-y border-dashed border-border py-12 text-center"
            >
                <div>
                    <h2 class="font-display text-2xl font-bold">
                        No recipe found
                    </h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Adjust the search or status filter.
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
                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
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

                            <span
                                class="absolute top-3 left-3 rounded-full bg-background/90 px-3 py-1.5 text-[0.65rem] font-bold tracking-[0.12em] uppercase backdrop-blur-md"
                            >
                                {{
                                    recipe.status === 'published'
                                        ? 'Ready'
                                        : 'Draft'
                                }}
                            </span>
                            <span
                                class="absolute right-3 bottom-3 flex size-10 translate-y-2 items-center justify-center rounded-full bg-background opacity-0 shadow-lg transition-all group-hover:translate-y-0 group-hover:opacity-100"
                            >
                                <ArrowUpRight class="size-4" />
                            </span>
                        </div>

                        <div class="px-1 pt-5">
                            <h2
                                class="font-display text-2xl leading-tight font-bold tracking-[-0.025em] transition-colors group-hover:text-primary"
                            >
                                {{ recipe.title }}
                            </h2>
                            <p
                                class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-muted-foreground"
                            >
                                {{
                                    recipe.description ||
                                    'A recipe ready for your notes.'
                                }}
                            </p>
                            <p
                                class="mt-4 text-xs font-medium text-muted-foreground"
                            >
                                {{ recipe.ingredients_count }} ingredients ·
                                {{ recipe.steps_count }} steps
                            </p>
                        </div>
                    </Link>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
