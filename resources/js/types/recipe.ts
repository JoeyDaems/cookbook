export type RecipeStatus = 'draft' | 'published';

export type RecipeVisibility = 'private' | 'public';

export type RecipeCookbookSummary = {
    id: number;
    name: string;
};

export type RecipeIngredient = {
    id: number;
    position: number;
    amount: string | null;
    unit: string | null;
    name: string;
    notes: string | null;
};

export type RecipeStep = {
    id: number;
    position: number;
    instruction: string;
};

export type RecipePrimaryImage = {
    id: number;
    url: string;
    thumb_url: string;
    alt: string;
    width: number;
    height: number;
};

export type RecipeCookVerdict = 'again' | 'tweaks';

export type Recipe = {
    id: number;
    title: string;
    description: string | null;
    /** Private to the owner: kitchen notes and what to change next time. */
    notes: string | null;
    source_url: string | null;
    cooks_count: number;
    last_cook: { verdict: RecipeCookVerdict | null; cooked_at: string } | null;
    servings: number | null;
    prep_minutes: number | null;
    cook_minutes: number | null;
    status: RecipeStatus;
    visibility: RecipeVisibility;
    published_at: string | null;
    created_at: string;
    updated_at: string;
    primary_image: RecipePrimaryImage | null;
    cookbooks: RecipeCookbookSummary[];
    ingredients: RecipeIngredient[];
    steps: RecipeStep[];
};

export type RecipeListItem = {
    id: number;
    title: string;
    description: string | null;
    servings: number | null;
    prep_minutes: number | null;
    cook_minutes: number | null;
    status: RecipeStatus;
    visibility: RecipeVisibility;
    published_at: string | null;
    ingredients_count: number;
    steps_count: number;
    primary_image: RecipePrimaryImage | null;
    cookbooks: RecipeCookbookSummary[];
    updated_at: string;
};

export type RecipeFormIngredient = {
    amount: string;
    unit: string;
    name: string;
    notes: string;
};

export type RecipeFormStep = {
    instruction: string;
};

/** A recipe read from a link, before it is checked and saved. */
export type ImportedRecipe = {
    title: string;
    description: string | null;
    servings: number | null;
    prep_minutes: number | null;
    cook_minutes: number | null;
    ingredients: string[];
    steps: string[];
    image_url: string | null;
    source_url: string | null;
    read_from: 'url' | 'photo' | 'text';
};

export type RecipeFormData = {
    title: string;
    description: string;
    notes: string;
    source_url: string;
    servings: string;
    prep_minutes: string;
    cook_minutes: string;
    status: RecipeStatus;
    visibility: RecipeVisibility;
    image: File | null;
    /** A photo on another site (an imported recipe's cover), downloaded on save. */
    image_url: string;
    image_alt: string;
    remove_image: boolean;
    cookbook_ids: number[];
    ingredients: RecipeFormIngredient[];
    steps: RecipeFormStep[];
};
