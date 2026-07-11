<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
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
        <div
            class="page-enter mx-auto flex w-full max-w-5xl flex-1 flex-col px-4 py-8 sm:px-6 lg:py-12"
        >
            <section
                class="grid gap-5 border-b border-border/80 pb-9 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end"
            >
                <div class="space-y-2">
                    <p
                        class="text-xs font-bold tracking-[0.22em] text-primary uppercase"
                    >
                        Recipe editor
                    </p>
                    <h1
                        class="font-display text-5xl font-bold tracking-[-0.045em] sm:text-6xl"
                    >
                        Edit {{ recipe.title }}
                    </h1>
                    <p
                        class="max-w-2xl text-base leading-7 text-muted-foreground"
                    >
                        Keep the structure clean so the recipe stays easy to
                        revisit the next time you cook it.
                    </p>
                </div>

                <Button variant="outline" as-child>
                    <Link :href="RecipeController.show(recipe.id)">
                        View recipe
                    </Link>
                </Button>
            </section>

            <RecipeForm
                :recipe="recipe"
                :available-cookbooks="availableCookbooks"
                submit-label="Save changes"
            />
        </div>
    </AppLayout>
</template>
