<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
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
        <div
            class="page-enter mx-auto flex w-full max-w-4xl flex-1 flex-col px-4 py-8 sm:px-6 lg:py-12"
        >
            <section class="border-b border-border/80 pb-9">
                <div class="space-y-2">
                    <p
                        class="text-xs font-bold tracking-[0.22em] text-primary uppercase"
                    >
                        New cookbook
                    </p>
                    <h1
                        class="font-display text-5xl font-bold tracking-[-0.045em] sm:text-6xl"
                    >
                        Create a cookbook
                    </h1>
                    <p
                        class="max-w-2xl text-base leading-7 text-muted-foreground"
                    >
                        Start with a collection name, then choose the recipes
                        that belong together right now.
                    </p>
                </div>
            </section>

            <CookbookForm
                :available-recipes="availableRecipes"
                submit-label="Create cookbook"
            />
        </div>
    </AppLayout>
</template>
