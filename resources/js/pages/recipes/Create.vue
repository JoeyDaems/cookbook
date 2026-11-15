<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RecipeForm from '@/components/recipes/RecipeForm.vue';
import type { ImportedRecipe, RecipeCookbookSummary } from '@/types';

type Props = {
    availableCookbooks: RecipeCookbookSummary[];
    importedRecipe?: ImportedRecipe | null;
    canReadPhotos: boolean;
};

defineProps<Props>();
</script>

<template>
    <div>
        <Head title="New recipe" />
        <RecipeForm
            :key="importedRecipe?.title ?? 'blank'"
            :available-cookbooks="availableCookbooks"
            :imported="importedRecipe"
            :can-read-photos="canReadPhotos"
        />
    </div>
</template>
