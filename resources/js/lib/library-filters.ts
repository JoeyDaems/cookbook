import type {
    CookbookListItem,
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
};

export type CookbookFilters = {
    query: string;
    sort: LibrarySort;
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

export function filterCookbooks(
    cookbooks: CookbookListItem[],
    filters: CookbookFilters,
): CookbookListItem[] {
    return [...cookbooks]
        .filter((cookbook) => matchesQuery([cookbook.name], filters.query))
        .sort(
            sortBy(
                filters.sort,
                (cookbook) => cookbook.updated_at,
                (cookbook) => cookbook.name,
            ),
        );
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
