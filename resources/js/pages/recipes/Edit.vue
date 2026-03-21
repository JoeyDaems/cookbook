<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import Heading from '@/components/Heading.vue';
import RecipeForm from '@/components/recipes/RecipeForm.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Recipe, RecipeCookbookSummary } from '@/types';

type Props = {
    recipe: Recipe;
    availableCookbooks: RecipeCookbookSummary[];
};

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
    },
    {
        title: props.recipe.title,
        href: RecipeController.show(props.recipe.id),
    },
    {
        title: 'Edit',
        href: RecipeController.edit(props.recipe.id),
    },
];
</script>

<template>
    <Head :title="`Edit ${recipe.title}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <Heading
                    :title="`Edit ${recipe.title}`"
                    description="Keep the structure clean so the recipe stays easy to revisit."
                />

                <Button variant="outline" as-child>
                    <Link :href="RecipeController.show(recipe.id)"
                        >View recipe</Link
                    >
                </Button>
            </div>

            <RecipeForm
                :recipe="recipe"
                :available-cookbooks="availableCookbooks"
                submit-label="Save changes"
            />
        </div>
    </AppLayout>
</template>
