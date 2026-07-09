<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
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
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="grid gap-5 rounded-[2rem] border border-border/70 bg-background/78 p-6 lg:grid-cols-[minmax(0,1fr)_auto]"
            >
                <div class="space-y-4">
                    <div class="space-y-2">
                        <p
                            class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                        >
                            Cookbook details
                        </p>
                        <h1 class="text-3xl font-semibold tracking-tight">
                            {{ cookbook.name }}
                        </h1>
                        <p
                            class="max-w-3xl text-sm leading-6 text-muted-foreground"
                        >
                            A reusable collection of recipes from your library.
                            Keep sets together for weekly cooking, events, or
                            specific projects.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3 text-sm">
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{
                                cookbook.recipes.length === 1
                                    ? '1 linked recipe'
                                    : `${cookbook.recipes.length} linked recipes`
                            }}
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            Updated {{ formatDate(cookbook.updated_at) }}
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3 lg:justify-end">
                    <Button variant="outline" as-child>
                        <Link :href="CookbookController.edit(cookbook.id)">
                            Edit cookbook
                        </Link>
                    </Button>
                    <Button variant="destructive" @click="destroyCookbook">
                        Delete cookbook
                    </Button>
                </div>
            </section>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="grid gap-6">
                    <section
                        class="grid gap-3 rounded-[1.75rem] border border-border/70 bg-background/70 p-4 lg:grid-cols-[minmax(0,1fr)_11rem_10rem]"
                    >
                        <div class="grid gap-2">
                            <label
                                for="cookbook-recipe-search"
                                class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                            >
                                Search recipes
                            </label>
                            <Input
                                id="cookbook-recipe-search"
                                v-model="query"
                                type="search"
                                placeholder="Search titles or notes"
                            />
                        </div>

                        <div class="grid gap-2">
                            <label
                                for="cookbook-recipe-status"
                                class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                            >
                                Status
                            </label>
                            <select
                                id="cookbook-recipe-status"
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
                                for="cookbook-recipe-sort"
                                class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                            >
                                Sort
                            </label>
                            <select
                                id="cookbook-recipe-sort"
                                v-model="sort"
                                class="h-9 rounded-full border border-input bg-background/80 px-3 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="recent">Recently updated</option>
                                <option value="title">Title</option>
                            </select>
                        </div>
                    </section>

                    <section
                        v-if="cookbook.recipes.length === 0"
                        class="grid gap-4 rounded-[2rem] border border-dashed border-border/80 bg-background/70 p-8"
                    >
                        <div class="space-y-2">
                            <h2 class="text-xl font-semibold tracking-tight">
                                This cookbook is empty
                            </h2>
                            <p
                                class="max-w-xl text-sm leading-6 text-muted-foreground"
                            >
                                Edit the cookbook to add recipes from your
                                library and turn it into a reusable set.
                            </p>
                        </div>

                        <div>
                            <Button variant="outline" as-child>
                                <Link
                                    :href="CookbookController.edit(cookbook.id)"
                                >
                                    Add recipes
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
                            Adjust the filters to bring recipes back into view.
                        </p>
                    </section>

                    <section
                        v-else
                        class="overflow-hidden rounded-[2rem] border border-border/70 bg-background/72"
                    >
                        <article
                            v-for="recipe in filteredRecipes"
                            :key="recipe.id"
                            class="grid gap-4 border-b border-border/60 p-5 transition-colors last:border-b-0 hover:bg-accent/18 md:grid-cols-[minmax(0,1fr)_auto] md:items-center"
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
                                            'No description yet. Open the recipe to add more context.'
                                        }}
                                    </p>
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
                                    <span
                                        >Updated
                                        {{
                                            formatDate(recipe.updated_at)
                                        }}</span
                                    >
                                </div>
                            </div>

                            <div
                                class="flex flex-row gap-2 md:flex-col md:items-end md:justify-between"
                            >
                                <Button as-child>
                                    <Link
                                        :href="RecipeController.show(recipe.id)"
                                    >
                                        Open
                                    </Link>
                                </Button>
                                <Button variant="outline" as-child>
                                    <Link
                                        :href="RecipeController.edit(recipe.id)"
                                    >
                                        Edit
                                    </Link>
                                </Button>
                            </div>
                        </article>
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
                                High-level context for this collection.
                            </p>
                        </div>

                        <dl class="grid gap-3 text-sm">
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <dt class="text-muted-foreground">Recipes</dt>
                                <dd>{{ cookbook.recipes.length }}</dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <dt class="text-muted-foreground">Updated</dt>
                                <dd>{{ formatDate(cookbook.updated_at) }}</dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <dt class="text-muted-foreground">Created</dt>
                                <dd>{{ formatDate(cookbook.created_at) }}</dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
