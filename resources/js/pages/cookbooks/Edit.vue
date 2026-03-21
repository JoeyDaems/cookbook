<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import CookbookForm from '@/components/cookbooks/CookbookForm.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    BreadcrumbItem,
    Cookbook,
    CookbookSelectableRecipe,
} from '@/types';

type Props = {
    cookbook: Cookbook;
    availableRecipes: CookbookSelectableRecipe[];
};

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
    },
    {
        title: props.cookbook.name,
        href: CookbookController.show(props.cookbook.id),
    },
    {
        title: 'Edit',
        href: CookbookController.edit(props.cookbook.id),
    },
];
</script>

<template>
    <Head :title="`Edit ${cookbook.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <Heading
                    :title="`Edit ${cookbook.name}`"
                    description="Adjust the collection name and swap recipes in or out as the set evolves."
                />

                <Button variant="outline" as-child>
                    <Link :href="CookbookController.show(cookbook.id)">
                        View cookbook
                    </Link>
                </Button>
            </div>

            <CookbookForm
                :cookbook="cookbook"
                :available-recipes="availableRecipes"
                submit-label="Save changes"
            />
        </div>
    </AppLayout>
</template>
