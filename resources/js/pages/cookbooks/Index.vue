<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, CookbookListItem } from '@/types';

type Props = {
    cookbooks: CookbookListItem[];
};

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
    },
];

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Cookbooks" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <Heading
                    title="My cookbooks"
                    description="Group recipes into reusable collections without duplicating the recipe itself."
                />

                <Button as-child>
                    <Link :href="CookbookController.create()"
                        >New cookbook</Link
                    >
                </Button>
            </div>

            <Card v-if="cookbooks.length === 0" class="border-dashed">
                <CardHeader>
                    <CardTitle>No cookbooks yet</CardTitle>
                    <CardDescription>
                        Create a cookbook to start organizing your recipe
                        library into collections.
                    </CardDescription>
                </CardHeader>
                <CardFooter>
                    <Button as-child>
                        <Link :href="CookbookController.create()">
                            Create your first cookbook
                        </Link>
                    </Button>
                </CardFooter>
            </Card>

            <div v-else class="grid gap-4 xl:grid-cols-2">
                <Card v-for="cookbook in cookbooks" :key="cookbook.id">
                    <CardHeader class="gap-3">
                        <div class="space-y-1">
                            <CardTitle class="text-xl">
                                {{ cookbook.name }}
                            </CardTitle>
                            <CardDescription>
                                {{ cookbook.recipes_count }} recipes
                            </CardDescription>
                        </div>
                    </CardHeader>

                    <CardFooter class="flex items-center justify-between gap-3">
                        <span class="text-sm text-muted-foreground">
                            Updated {{ formatDate(cookbook.updated_at) }}
                        </span>

                        <div class="flex gap-3">
                            <Button as-child>
                                <Link
                                    :href="CookbookController.show(cookbook.id)"
                                >
                                    Open
                                </Link>
                            </Button>
                            <Button variant="outline" as-child>
                                <Link
                                    :href="CookbookController.edit(cookbook.id)"
                                >
                                    Edit
                                </Link>
                            </Button>
                        </div>
                    </CardFooter>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
