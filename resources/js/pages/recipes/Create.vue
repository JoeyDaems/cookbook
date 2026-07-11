<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import RecipeForm from '@/components/recipes/RecipeForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, RecipeCookbookSummary } from '@/types';

type Props = {
    availableCookbooks: RecipeCookbookSummary[];
};

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
    },
    {
        title: 'New recipe',
        href: RecipeController.create(),
    },
];
</script>

<template>
    <Head title="New recipe" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="page-enter mx-auto flex w-full max-w-5xl flex-1 flex-col px-4 py-8 sm:px-6 lg:py-12"
        >
            <section class="border-b border-border/80 pb-9">
                <div class="space-y-2">
                    <p
                        class="text-xs font-bold tracking-[0.22em] text-primary uppercase"
                    >
                        New recipe
                    </p>
                    <h1
                        class="font-display text-5xl font-bold tracking-[-0.045em] sm:text-6xl"
                    >
                        Add a recipe
                    </h1>
                    <p
                        class="max-w-2xl text-base leading-7 text-muted-foreground"
                    >
                        Start with the essentials, save a draft, and come back
                        to the details when you are ready to refine it.
                    </p>
                </div>
            </section>

            <RecipeForm
                :available-cookbooks="availableCookbooks"
                submit-label="Create recipe"
            />
        </div>
    </AppLayout>
</template>
