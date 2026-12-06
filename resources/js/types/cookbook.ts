import type {
    RecipePrimaryImage,
    RecipeStatus,
    RecipeVisibility,
} from './recipe';

export type CookbookListItem = {
    id: number;
    name: string;
    recipes_count: number;
    cover_images: RecipePrimaryImage[];
    updated_at: string;
};

export type CookbookRecipeListItem = {
    id: number;
    title: string;
    description: string | null;
    servings: number | null;
    prep_minutes: number | null;
    cook_minutes: number | null;
    status: RecipeStatus;
    visibility: RecipeVisibility;
    ingredients_count: number;
    steps_count: number;
    primary_image: RecipePrimaryImage | null;
    updated_at: string;
};

export type Cookbook = {
    id: number;
    name: string;
    created_at: string;
    updated_at: string;
    recipes: CookbookRecipeListItem[];
};

export type CookbookSelectableRecipe = CookbookRecipeListItem;

export type CookbookFormData = {
    name: string;
    recipe_ids: number[];
};
