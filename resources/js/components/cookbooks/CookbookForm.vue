<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    Cookbook,
    CookbookFormData,
    CookbookSelectableRecipe,
} from '@/types';

type Props = {
    cookbook?: Cookbook;
    availableRecipes: CookbookSelectableRecipe[];
    submitLabel?: string;
};

const props = withDefaults(defineProps<Props>(), {
    cookbook: undefined,
    submitLabel: 'Save cookbook',
});

const form = useForm<CookbookFormData>(buildFormData(props.cookbook));

function submit(): void {
    const action = props.cookbook
        ? CookbookController.update(props.cookbook.id)
        : CookbookController.store();

    form.transform((data) => ({
        ...data,
        name: data.name.trim(),
        recipe_ids: [...data.recipe_ids].sort((left, right) => left - right),
    })).submit(action.method, action.url, {
        preserveScroll: true,
    });
}

function buildFormData(cookbook?: Cookbook): CookbookFormData {
    if (!cookbook) {
        return {
            name: '',
            recipe_ids: [],
        };
    }

    return {
        name: cookbook.name,
        recipe_ids: cookbook.recipes.map((recipe) => recipe.id),
    };
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Card>
            <CardHeader>
                <CardTitle>Basics</CardTitle>
                <CardDescription>
                    Keep the title short and recognizable so it is easy to pick
                    when assigning recipes.
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    type="text"
                    placeholder="Weeknight favorites"
                />
                <InputError :message="form.errors.name" />
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Recipes</CardTitle>
                <CardDescription>
                    Choose any recipes that belong in this cookbook. Recipes can
                    appear in more than one cookbook.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <InputError :message="form.errors.recipe_ids" />

                <div
                    v-if="availableRecipes.length === 0"
                    class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                >
                    No recipes in your library yet.
                    <Link
                        :href="RecipeController.create()"
                        class="font-medium text-primary underline underline-offset-4"
                    >
                        Create a recipe
                    </Link>
                    before building this cookbook.
                </div>

                <div v-else class="grid gap-3 xl:grid-cols-2">
                    <label
                        v-for="recipe in availableRecipes"
                        :key="recipe.id"
                        :for="`recipe-${recipe.id}`"
                        class="flex items-start gap-3 rounded-lg border p-4"
                    >
                        <input
                            :id="`recipe-${recipe.id}`"
                            v-model="form.recipe_ids"
                            :value="recipe.id"
                            type="checkbox"
                            class="mt-1 size-4 rounded border border-input text-primary focus-visible:ring-ring"
                        />

                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{
                                    recipe.title
                                }}</span>
                                <span
                                    class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                                >
                                    {{ recipe.status }}
                                </span>
                                <span
                                    class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground"
                                >
                                    {{ recipe.visibility }}
                                </span>
                            </div>

                            <p class="text-sm text-muted-foreground">
                                {{
                                    recipe.description ||
                                    'No description yet. You can still add it to this cookbook now.'
                                }}
                            </p>

                            <p class="text-xs text-muted-foreground">
                                {{ recipe.ingredients_count }} ingredients ·
                                {{ recipe.steps_count }} steps
                            </p>
                        </div>
                    </label>
                </div>
            </CardContent>
        </Card>

        <div class="flex flex-wrap gap-3">
            <Button type="submit" :disabled="form.processing">
                {{ submitLabel }}
            </Button>

            <Button variant="outline" as-child>
                <Link
                    :href="
                        cookbook
                            ? CookbookController.show(cookbook.id)
                            : CookbookController.index()
                    "
                >
                    Cancel
                </Link>
            </Button>
        </div>
    </form>
</template>
