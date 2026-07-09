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
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="rounded-[2rem] border border-border/70 bg-background/78 p-6"
            >
                <div class="space-y-2">
                    <p
                        class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                    >
                        New recipe
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        Create recipe
                    </h1>
                    <p
                        class="max-w-2xl text-sm leading-6 text-muted-foreground"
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
