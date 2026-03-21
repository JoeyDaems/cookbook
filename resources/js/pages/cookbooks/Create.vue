<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import Heading from '@/components/Heading.vue';
import CookbookForm from '@/components/cookbooks/CookbookForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, CookbookSelectableRecipe } from '@/types';

type Props = {
    availableRecipes: CookbookSelectableRecipe[];
};

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
    },
    {
        title: 'New cookbook',
        href: CookbookController.create(),
    },
];
</script>

<template>
    <Head title="New cookbook" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div class="rounded-2xl border bg-card p-6">
                <Heading
                    title="Create cookbook"
                    description="Start with a simple collection name and decide which recipes belong together."
                />
            </div>

            <CookbookForm
                :available-recipes="availableRecipes"
                submit-label="Create cookbook"
            />
        </div>
    </AppLayout>
</template>
