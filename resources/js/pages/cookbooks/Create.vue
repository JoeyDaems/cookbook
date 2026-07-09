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
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="rounded-[2rem] border border-border/70 bg-background/78 p-6"
            >
                <div class="space-y-2">
                    <p
                        class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                    >
                        New cookbook
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        Create cookbook
                    </h1>
                    <p
                        class="max-w-2xl text-sm leading-6 text-muted-foreground"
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
