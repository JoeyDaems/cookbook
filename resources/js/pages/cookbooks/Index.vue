<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookMarked,
    BookOpen,
    Plus,
    Search,
} from 'lucide-vue-next';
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
</script>

<template>
    <Head title="Cookbooks" />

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
                        <BookMarked class="size-4" />
                        Curated by you
                    </p>
                    <div class="space-y-3">
                        <h1
                            class="font-display text-5xl leading-[0.96] font-bold tracking-[-0.05em] sm:text-6xl lg:text-7xl"
                        >
                            Cookbooks for every table.
                        </h1>
                        <p
                            class="max-w-xl text-base leading-7 text-muted-foreground"
                        >
                            Gather recipes by season, occasion, person, or
                            simply the meals you want in next week’s rotation.
                        </p>
                    </div>
                </div>

                <Button as-child size="lg" class="self-start md:self-auto">
                    <Link :href="CookbookController.create()">
                        <Plus class="size-4" />
                        New cookbook
                    </Link>
                </Button>
            </section>

            <section
                class="flex flex-col gap-4 border-b border-border/80 py-6 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="relative w-full max-w-xl">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="cookbook-search"
                        v-model="query"
                        type="search"
                        placeholder="Search cookbooks"
                        class="pl-10"
                    />
                </div>

                <select
                    id="cookbook-sort"
                    v-model="sort"
                    aria-label="Sort cookbooks"
                    class="h-10 rounded-full border border-input bg-card/60 px-3.5 text-sm font-medium transition-colors outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                >
                    <option value="recent">Recently updated</option>
                    <option value="title">Alphabetical</option>
                </select>
            </section>

            <div class="flex items-center justify-between gap-4 py-6">
                <p class="text-sm text-muted-foreground">
                    <span class="font-semibold text-foreground">
                        {{ filteredCookbooks.length }}
                    </span>
                    {{
                        filteredCookbooks.length === 1
                            ? 'cookbook'
                            : 'cookbooks'
                    }}
                    <span v-if="cookbooks.length" class="hidden sm:inline">
                        · {{ linkedRecipes }} recipe links
                    </span>
                </p>
            </div>

            <section
                v-if="cookbooks.length === 0"
                class="grid min-h-[24rem] place-items-center border-y border-dashed border-border py-16 text-center"
            >
                <div class="max-w-md">
                    <span
                        class="mx-auto mb-6 flex size-14 items-center justify-center rounded-full bg-secondary text-secondary-foreground"
                    >
                        <BookOpen class="size-6" />
                    </span>
                    <h2 class="font-display text-3xl font-bold tracking-tight">
                        Start your first collection
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-muted-foreground">
                        Group weeknight staples, holiday dishes, or recipes you
                        want to pass on—all without duplicating them.
                    </p>
                    <Button as-child class="mt-6">
                        <Link :href="CookbookController.create()">
                            <Plus class="size-4" />
                            Create a cookbook
                        </Link>
                    </Button>
                </div>
            </section>

            <section
                v-else-if="filteredCookbooks.length === 0"
                class="grid min-h-[18rem] place-items-center border-y border-dashed border-border py-12 text-center"
            >
                <div class="max-w-md">
                    <h2 class="font-display text-2xl font-bold">
                        No cookbook found
                    </h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Try another title or clear the search field.
                    </p>
                </div>
            </section>

            <section
                v-else
                class="stagger-enter grid grid-cols-1 gap-5 md:grid-cols-2"
            >
                <Link
                    v-for="(cookbook, cookbookIndex) in filteredCookbooks"
                    :key="cookbook.id"
                    :href="CookbookController.show(cookbook.id)"
                    class="group grid min-h-72 overflow-hidden rounded-[1.75rem] border border-border/70 bg-card/65 transition-all duration-300 hover:-translate-y-1 hover:border-foreground/15 hover:shadow-[0_30px_60px_-45px_rgba(32,40,31,0.8)] focus-visible:ring-3 focus-visible:ring-ring/25 focus-visible:outline-none sm:grid-cols-[0.9fr_1.1fr]"
                >
                    <div
                        class="relative min-h-48 overflow-hidden bg-secondary sm:min-h-full"
                    >
                        <template v-if="cookbook.cover_images.length">
                            <div
                                class="grid h-full w-full"
                                :class="
                                    cookbook.cover_images.length > 1
                                        ? 'grid-cols-2'
                                        : 'grid-cols-1'
                                "
                            >
                                <img
                                    v-for="image in cookbook.cover_images.slice(
                                        0,
                                        2,
                                    )"
                                    :key="image.id"
                                    :src="image.thumb_url"
                                    :alt="image.alt"
                                    class="h-full min-h-48 w-full object-cover transition-transform duration-500 group-hover:scale-[1.04] sm:min-h-full"
                                />
                            </div>
                            <div
                                class="absolute inset-0 bg-[linear-gradient(0deg,rgba(24,31,24,0.25),transparent_60%)]"
                            />
                        </template>
                        <div
                            v-else
                            class="absolute inset-0 flex items-center justify-center overflow-hidden"
                            :class="
                                cookbookIndex % 3 === 0
                                    ? 'bg-[#6f8067]'
                                    : cookbookIndex % 3 === 1
                                      ? 'bg-[#9b6149]'
                                      : 'bg-[#927c5b]'
                            "
                        >
                            <BookOpen
                                class="size-24 -rotate-6 text-white/22 transition-transform duration-500 group-hover:scale-105 group-hover:rotate-0"
                            />
                            <div
                                class="absolute inset-4 rounded-2xl border border-white/18"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col justify-between p-6 sm:p-8">
                        <div>
                            <p
                                class="text-[0.65rem] font-bold tracking-[0.18em] text-primary uppercase"
                            >
                                Personal cookbook
                            </p>
                            <h2
                                class="mt-3 font-display text-3xl leading-tight font-bold tracking-[-0.035em] transition-colors group-hover:text-primary"
                            >
                                {{ cookbook.name }}
                            </h2>
                            <p class="mt-3 text-sm text-muted-foreground">
                                {{
                                    cookbook.recipes_count === 1
                                        ? '1 recipe in this collection'
                                        : `${cookbook.recipes_count} recipes in this collection`
                                }}
                            </p>
                        </div>

                        <div
                            class="mt-8 flex items-center justify-between text-sm font-semibold"
                        >
                            <span>Open cookbook</span>
                            <span
                                class="flex size-9 items-center justify-center rounded-full bg-secondary transition-transform duration-300 group-hover:translate-x-1"
                            >
                                <ArrowRight class="size-4" />
                            </span>
                        </div>
                    </div>
                </Link>
            </section>
        </div>
    </AppLayout>
</template>
