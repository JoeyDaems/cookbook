<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import CookbookForm from '@/components/cookbooks/CookbookForm.vue';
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
        <div
            class="page-enter mx-auto flex w-full max-w-4xl flex-1 flex-col px-4 py-8 sm:px-6 lg:py-12"
        >
            <section
                class="grid gap-5 border-b border-border/80 pb-9 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end"
            >
                <div class="space-y-2">
                    <p
                        class="text-xs font-bold tracking-[0.22em] text-primary uppercase"
                    >
                        Cookbook editor
                    </p>
                    <h1
                        class="font-display text-5xl font-bold tracking-[-0.045em] sm:text-6xl"
                    >
                        Edit {{ cookbook.name }}
                    </h1>
                    <p
                        class="max-w-2xl text-base leading-7 text-muted-foreground"
                    >
                        Adjust the collection name and swap recipes in or out as
                        the set evolves.
                    </p>
                </div>

                <Button variant="outline" as-child>
                    <Link :href="CookbookController.show(cookbook.id)">
                        View cookbook
                    </Link>
                </Button>
            </section>

            <CookbookForm
                :cookbook="cookbook"
                :available-recipes="availableRecipes"
                submit-label="Save changes"
            />
        </div>
    </AppLayout>
</template>
