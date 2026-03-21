<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import Heading from '@/components/Heading.vue';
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
            <div class="rounded-2xl border bg-card p-6">
                <Heading
                    title="Create recipe"
                    description="Start simple. You can save a draft now and refine the details later."
                />
            </div>

            <RecipeForm
                :available-cookbooks="availableCookbooks"
                submit-label="Create recipe"
            />
        </div>
    </AppLayout>
</template>
