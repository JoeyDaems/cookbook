import type {
    CookbookRecipeListItem,
    RecipeListItem,
    RecipeStatus,
    RecipeVisibility,
} from '@/types';

export type LibrarySort = 'recent' | 'title';

export type RecipeFilters = {
    query: string;
    status: 'all' | RecipeStatus;
    visibility: 'all' | RecipeVisibility;
    sort: LibrarySort;
    /** Only recipes whose prep + cook time is known and at most this long. */
    maxMinutes?: number | null;
    /** Only recipes in this cookbook. */
    cookbookId?: number | null;
};

export type CookbookRecipeFilters = {
    query: string;
    status: 'all' | RecipeStatus;
    sort: LibrarySort;
};

export function filterRecipes(
    recipes: RecipeListItem[],
    filters: RecipeFilters,
): RecipeListItem[] {
    return [...recipes]
        .filter((recipe) => {
            if (filters.status !== 'all' && recipe.status !== filters.status) {
                return false;
            }

            if (
                filters.visibility !== 'all' &&
                recipe.visibility !== filters.visibility
            ) {
                return false;
            }

            if (filters.maxMinutes != null) {
                const minutes = totalRecipeMinutes(recipe);

                if (minutes === null || minutes > filters.maxMinutes) {
                    return false;
                }
            }

            if (
                filters.cookbookId != null &&
                !recipe.cookbooks.some(
                    (cookbook) => cookbook.id === filters.cookbookId,
                )
            ) {
                return false;
            }

            return matchesQuery(
                [
                    recipe.title,
                    recipe.description,
                    ...recipe.cookbooks.map((cookbook) => cookbook.name),
                ],
                filters.query,
            );
        })
        .sort(
            sortBy(
                filters.sort,
                (recipe) => recipe.updated_at,
                (recipe) => recipe.title,
            ),
        );
}

/** Prep + cook minutes, or null when neither is known. */
export function totalRecipeMinutes(recipe: {
    prep_minutes: number | null;
    cook_minutes: number | null;
}): number | null {
    if (recipe.prep_minutes === null && recipe.cook_minutes === null) {
        return null;
    }

    return (recipe.prep_minutes ?? 0) + (recipe.cook_minutes ?? 0);
}

export function filterCookbookRecipes(
    recipes: CookbookRecipeListItem[],
    filters: CookbookRecipeFilters,
): CookbookRecipeListItem[] {
    return [...recipes]
        .filter((recipe) => {
            if (filters.status !== 'all' && recipe.status !== filters.status) {
                return false;
            }

            return matchesQuery(
                [recipe.title, recipe.description],
                filters.query,
            );
        })
        .sort(
            sortBy(
                filters.sort,
                (recipe) => recipe.updated_at,
                (recipe) => recipe.title,
            ),
        );
}

function matchesQuery(
    fragments: Array<string | null | undefined>,
    query: string,
): boolean {
    const normalizedQuery = query.trim().toLowerCase();

    if (normalizedQuery === '') {
        return true;
    }

    return fragments.some((fragment) =>
        (fragment ?? '').toLowerCase().includes(normalizedQuery),
    );
}

function sortBy<T>(
    sort: LibrarySort,
    dateSelector: (value: T) => string,
    titleSelector: (value: T) => string,
): (left: T, right: T) => number {
    if (sort === 'title') {
        return (left, right) =>
            titleSelector(left).localeCompare(titleSelector(right), undefined, {
                sensitivity: 'base',
            });
    }

    return (left, right) =>
        new Date(dateSelector(right)).getTime() -
        new Date(dateSelector(left)).getTime();
}
