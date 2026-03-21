<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, RecipeListItem } from '@/types';

type Props = {
    recipes: RecipeListItem[];
};

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
    },
];

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function totalMinutes(recipe: RecipeListItem): number | null {
    if (recipe.prep_minutes === null && recipe.cook_minutes === null) {
        return null;
    }

    return (recipe.prep_minutes ?? 0) + (recipe.cook_minutes ?? 0);
}
</script>

<template>
    <Head title="Recipes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 md:flex-row md:items-end md:justify-between"
            >
                <Heading
                    title="My recipes"
                    description="Capture dishes, iterate on them, and keep your best versions close."
                />

                <Button as-child>
                    <Link :href="RecipeController.create()">New recipe</Link>
                </Button>
            </div>

            <Card v-if="recipes.length === 0" class="border-dashed">
                <CardHeader>
                    <CardTitle>No recipes yet</CardTitle>
                    <CardDescription>
                        Create the first recipe and use this as your working
                        cookbook.
                    </CardDescription>
                </CardHeader>
                <CardFooter>
                    <Button as-child>
                        <Link :href="RecipeController.create()"
                            >Create your first recipe</Link
                        >
                    </Button>
                </CardFooter>
            </Card>

            <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <Card
                    v-for="recipe in recipes"
                    :key="recipe.id"
                    class="overflow-hidden"
                >
                    <div
                        v-if="recipe.primary_image"
                        class="aspect-[16/9] overflow-hidden border-b bg-muted/40"
                    >
                        <img
                            :src="recipe.primary_image.thumb_url"
                            :alt="recipe.primary_image.alt"
                            class="h-full w-full object-cover"
                        />
                    </div>

                    <CardHeader class="gap-3">
                        <div class="flex flex-wrap items-center gap-2">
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
                            <CardTitle class="text-xl">
                                {{ recipe.title }}
                            </CardTitle>
                            <CardDescription>
                                {{
                                    recipe.description ||
                                    'No description yet. Open the recipe and add context when you refine it.'
                                }}
                            </CardDescription>
                        </div>
                    </CardHeader>

                    <CardContent
                        class="grid gap-3 text-sm text-muted-foreground"
                    >
                        <div class="flex flex-wrap gap-3">
                            <span
                                >{{
                                    recipe.ingredients_count
                                }}
                                ingredients</span
                            >
                            <span>{{ recipe.steps_count }} steps</span>
                            <span v-if="recipe.servings !== null">
                                Serves {{ recipe.servings }}
                            </span>
                            <span v-if="totalMinutes(recipe) !== null">
                                {{ totalMinutes(recipe) }} min total
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span
                                v-if="recipe.cookbooks.length === 0"
                                class="text-sm text-muted-foreground"
                            >
                                No cookbooks yet
                            </span>
                            <span
                                v-for="cookbook in recipe.cookbooks"
                                :key="cookbook.id"
                                class="rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                            >
                                {{ cookbook.name }}
                            </span>
                        </div>

                        <p>Updated {{ formatDate(recipe.updated_at) }}</p>
                    </CardContent>

                    <CardFooter class="gap-3">
                        <Button as-child>
                            <Link :href="RecipeController.show(recipe.id)"
                                >Open recipe</Link
                            >
                        </Button>
                        <Button variant="outline" as-child>
                            <Link :href="RecipeController.edit(recipe.id)"
                                >Edit</Link
                            >
                        </Button>
                    </CardFooter>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
