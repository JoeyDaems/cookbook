<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Cookbook } from '@/types';

type Props = {
    cookbook: Cookbook;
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
];

function destroyCookbook(): void {
    if (!window.confirm(`Delete "${props.cookbook.name}"?`)) {
        return;
    }

    const action = CookbookController.destroy(props.cookbook.id);

    router.visit(action.url, {
        method: action.method,
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}
</script>

<template>
    <Head :title="cookbook.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <Heading
                    :title="cookbook.name"
                    :description="'A reusable collection of recipes from your personal library.'"
                />

                <div class="flex flex-wrap gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="CookbookController.edit(cookbook.id)">
                            Edit cookbook
                        </Link>
                    </Button>
                    <Button variant="destructive" @click="destroyCookbook">
                        Delete cookbook
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 xl:grid-cols-[320px_1fr]">
                <Card>
                    <CardHeader>
                        <CardTitle>Details</CardTitle>
                        <CardDescription>
                            The quick facts you will usually want at a glance.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div
                            class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                        >
                            <span class="text-muted-foreground">Recipes</span>
                            <span>{{ cookbook.recipes.length }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-4 border-b pb-3 last:border-b-0 last:pb-0"
                        >
                            <span class="text-muted-foreground">Updated</span>
                            <span>{{ formatDate(cookbook.updated_at) }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-4 last:border-b-0"
                        >
                            <span class="text-muted-foreground">Created</span>
                            <span>{{ formatDate(cookbook.created_at) }}</span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Recipes</CardTitle>
                        <CardDescription>
                            {{ cookbook.recipes.length }} linked recipes
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div
                            v-if="cookbook.recipes.length === 0"
                            class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                        >
                            This cookbook is empty. Edit it to add recipes from
                            your library.
                        </div>

                        <div v-else class="grid gap-4 xl:grid-cols-2">
                            <Card
                                v-for="recipe in cookbook.recipes"
                                :key="recipe.id"
                                class="shadow-none"
                            >
                                <CardHeader class="gap-3">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                                        >
                                            {{ recipe.status }}
                                        </span>
                                        <span
                                            class="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                        >
                                            {{ recipe.visibility }}
                                        </span>
                                    </div>

                                    <div class="space-y-1">
                                        <CardTitle class="text-lg">
                                            {{ recipe.title }}
                                        </CardTitle>
                                        <CardDescription>
                                            {{
                                                recipe.description ||
                                                'No description yet. Open the recipe to refine it.'
                                            }}
                                        </CardDescription>
                                    </div>
                                </CardHeader>

                                <CardContent
                                    class="space-y-3 text-sm text-muted-foreground"
                                >
                                    <div class="flex flex-wrap gap-3">
                                        <span>
                                            {{
                                                recipe.ingredients_count
                                            }}
                                            ingredients
                                        </span>
                                        <span
                                            >{{
                                                recipe.steps_count
                                            }}
                                            steps</span
                                        >
                                    </div>

                                    <div class="flex gap-3">
                                        <Button as-child>
                                            <Link
                                                :href="
                                                    RecipeController.show(
                                                        recipe.id,
                                                    )
                                                "
                                            >
                                                Open recipe
                                            </Link>
                                        </Button>
                                        <Button variant="outline" as-child>
                                            <Link
                                                :href="
                                                    RecipeController.edit(
                                                        recipe.id,
                                                    )
                                                "
                                            >
                                                Edit
                                            </Link>
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
