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
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <section
                class="grid gap-5 rounded-[2rem] border border-border/70 bg-background/78 p-6 lg:grid-cols-[minmax(0,1fr)_auto]"
            >
                <div class="space-y-2">
                    <p
                        class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                    >
                        Cookbook editor
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        Edit {{ cookbook.name }}
                    </h1>
                    <p
                        class="max-w-2xl text-sm leading-6 text-muted-foreground"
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
