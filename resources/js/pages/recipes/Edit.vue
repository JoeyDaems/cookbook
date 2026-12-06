<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RecipeForm from '@/components/recipes/RecipeForm.vue';
import type { Recipe, RecipeCookbookSummary } from '@/types';

type Props = {
    recipe: Recipe;
    availableCookbooks: RecipeCookbookSummary[];
};

defineProps<Props>();
</script>

<template>
    <div>
        <Head :title="`Edit ${recipe.title}`" />
        <RecipeForm
            :recipe="recipe"
            :available-cookbooks="availableCookbooks"
            submit-label="Save"
        />
    </div>
</template>
