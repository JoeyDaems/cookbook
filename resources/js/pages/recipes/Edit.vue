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
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="grid gap-5 rounded-[2rem] border border-border/70 bg-background/78 p-6 lg:grid-cols-[minmax(0,1fr)_auto]"
            >
                <div class="space-y-2">
                    <p
                        class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                    >
                        Recipe editor
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        Edit {{ recipe.title }}
                    </h1>
                    <p
                        class="max-w-2xl text-sm leading-6 text-muted-foreground"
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
