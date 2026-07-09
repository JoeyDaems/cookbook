<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { filterCookbooks } from '@/lib/library-filters';
import type { LibrarySort } from '@/lib/library-filters';
import type { BreadcrumbItem, CookbookListItem } from '@/types';

type Props = {
    cookbooks: CookbookListItem[];
};

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
    },
];

const query = ref('');
const sort = ref<LibrarySort>('recent');

const filteredCookbooks = computed(() =>
    filterCookbooks(props.cookbooks, {
        query: query.value,
        sort: sort.value,
    }),
);

const linkedRecipes = computed(() =>
    props.cookbooks.reduce(
        (total, cookbook) => total + cookbook.recipes_count,
        0,
    ),
);

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Cookbooks" />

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
                            Cookbook sets
                        </p>
                        <div class="space-y-2">
                            <h1 class="text-3xl font-semibold tracking-tight">
                                Cookbooks
                            </h1>
                            <p
                                class="max-w-2xl text-sm leading-6 text-muted-foreground"
                            >
                                Group recipes into reusable collections without
                                losing the original working recipe.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3 text-sm">
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ cookbooks.length }} collections
                        </div>
                        <div
                            class="rounded-full border border-border/70 bg-card/70 px-4 py-2"
                        >
                            {{ linkedRecipes }} total recipe links
                        </div>
                    </div>
                </div>

                <Button as-child class="h-11 px-5">
                    <Link :href="CookbookController.create()"
                        >New cookbook</Link
                    >
                </Button>
            </section>

            <section
                class="grid gap-3 rounded-[1.75rem] border border-border/70 bg-background/70 p-4 lg:grid-cols-[minmax(0,1fr)_10rem]"
            >
                <div class="grid gap-2">
                    <label
                        for="cookbook-search"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Search
                    </label>
                    <Input
                        id="cookbook-search"
                        v-model="query"
                        type="search"
                        placeholder="Search cookbooks"
                    />
                </div>

                <div class="grid gap-2">
                    <label
                        for="cookbook-sort"
                        class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                    >
                        Sort
                    </label>
                    <select
                        id="cookbook-sort"
                        v-model="sort"
                        class="h-9 rounded-full border border-input bg-background/80 px-3 text-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="recent">Recently updated</option>
                        <option value="title">Title</option>
                    </select>
                </div>
            </section>

            <section
                v-if="cookbooks.length === 0"
                class="grid gap-4 rounded-[2rem] border border-dashed border-border/80 bg-background/70 p-8 text-left"
            >
                <div class="space-y-2">
                    <h2 class="text-xl font-semibold tracking-tight">
                        No cookbooks yet
                    </h2>
                    <p class="max-w-xl text-sm leading-6 text-muted-foreground">
                        Create a collection when you want a reusable set for
                        weeknights, events, or seasonal menus.
                    </p>
                </div>

                <div>
                    <Button as-child>
                        <Link :href="CookbookController.create()">
                            Create your first cookbook
                        </Link>
                    </Button>
                </div>
            </section>

            <section
                v-else-if="filteredCookbooks.length === 0"
                class="grid gap-2 rounded-[2rem] border border-dashed border-border/80 bg-background/70 p-8"
            >
                <h2 class="text-xl font-semibold tracking-tight">
                    No cookbooks match this search
                </h2>
                <p class="text-sm leading-6 text-muted-foreground">
                    Clear the search field or try another cookbook name.
                </p>
            </section>

            <section
                v-else
                class="overflow-hidden rounded-[2rem] border border-border/70 bg-background/72"
            >
                <article
                    v-for="cookbook in filteredCookbooks"
                    :key="cookbook.id"
                    class="grid gap-4 border-b border-border/60 p-5 transition-colors last:border-b-0 hover:bg-accent/18 md:grid-cols-[minmax(0,1fr)_auto] md:items-center"
                >
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Link
                                :href="CookbookController.show(cookbook.id)"
                                class="inline-block text-xl font-semibold tracking-tight transition-opacity hover:opacity-80"
                            >
                                {{ cookbook.name }}
                            </Link>
                            <p class="text-sm leading-6 text-muted-foreground">
                                {{
                                    cookbook.recipes_count === 1
                                        ? '1 linked recipe'
                                        : `${cookbook.recipes_count} linked recipes`
                                }}
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap gap-3 text-sm text-muted-foreground"
                        >
                            <span
                                >Updated
                                {{ formatDate(cookbook.updated_at) }}</span
                            >
                        </div>
                    </div>

                    <div
                        class="flex flex-row gap-2 md:flex-col md:items-end md:justify-between"
                    >
                        <Button as-child>
                            <Link :href="CookbookController.show(cookbook.id)">
                                Open
                            </Link>
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="CookbookController.edit(cookbook.id)">
                                Edit
                            </Link>
                        </Button>
                    </div>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
