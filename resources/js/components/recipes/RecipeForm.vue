<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { CirclePlus, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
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
import {
    formatFileSize,
    optimizeRecipeImageForUpload,
} from '@/lib/recipe-image-upload';
import type {
    RecipeCookbookSummary,
    Recipe,
    RecipeFormData,
    RecipeFormIngredient,
    RecipeFormStep,
} from '@/types';

type Props = {
    recipe?: Recipe;
    availableCookbooks: RecipeCookbookSummary[];
    submitLabel?: string;
};

const props = withDefaults(defineProps<Props>(), {
    recipe: undefined,
    submitLabel: 'Save recipe',
});

const form = useForm<RecipeFormData>(buildFormData(props.recipe));
const imageInput = ref<HTMLInputElement | null>(null);
const imagePreparationMessage = ref<string | null>(null);
const isPreparingImage = ref(false);
const temporaryImageUrl = ref<string | null>(null);

const cancelHref = computed(() =>
    props.recipe
        ? RecipeController.show(props.recipe.id)
        : RecipeController.index(),
);

const hasExistingImage = computed(
    () => (props.recipe?.primary_image ?? null) !== null,
);

const imagePreview = computed(() => {
    if (temporaryImageUrl.value !== null) {
        return {
            url: temporaryImageUrl.value,
            alt: imagePreviewAlt.value,
        };
    }

    if (form.remove_image) {
        return null;
    }

    return props.recipe?.primary_image ?? null;
});

const imagePreviewAlt = computed(
    () =>
        form.image_alt.trim() ||
        props.recipe?.primary_image?.alt ||
        form.title.trim() ||
        'Recipe image',
);

function submit(): void {
    const action = props.recipe
        ? RecipeController.update(props.recipe.id)
        : RecipeController.store();

    form.transform((data) => ({
        ...data,
        image: data.image,
        image_alt: data.image_alt.trim(),
        remove_image: data.remove_image,
        ingredients: data.ingredients
            .filter((ingredient) => hasIngredientContent(ingredient))
            .map((ingredient) => ({
                amount: ingredient.amount.trim(),
                unit: ingredient.unit.trim(),
                name: ingredient.name.trim(),
                notes: ingredient.notes.trim(),
            })),
        steps: data.steps
            .filter((step) => step.instruction.trim() !== '')
            .map((step) => ({
                instruction: step.instruction.trim(),
            })),
    })).submit(action.method, action.url, {
        forceFormData: true,
        preserveScroll: true,
    });
}

async function handleImageChange(event: Event): Promise<void> {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    releaseTemporaryImageUrl();
    form.clearErrors('image');
    imagePreparationMessage.value = null;

    if (file === null) {
        form.image = null;

        return;
    }

    isPreparingImage.value = true;

    try {
        const preparedImage = await optimizeRecipeImageForUpload(file);

        form.image = preparedImage;
        form.remove_image = false;
        temporaryImageUrl.value = URL.createObjectURL(preparedImage);

        if (preparedImage !== file) {
            imagePreparationMessage.value = `Prepared for upload: ${formatFileSize(
                file.size,
            )} to ${formatFileSize(preparedImage.size)}.`;
        }
    } catch {
        clearSelectedImage();
        form.setError(
            'image',
            'Unable to prepare this image in the browser. Try a smaller file.',
        );
    } finally {
        isPreparingImage.value = false;
    }
}

function clearSelectedImage(): void {
    form.image = null;
    imagePreparationMessage.value = null;

    if (imageInput.value !== null) {
        imageInput.value.value = '';
    }

    releaseTemporaryImageUrl();
}

function removeCurrentImage(): void {
    clearSelectedImage();
    form.remove_image = true;
}

function restoreCurrentImage(): void {
    form.remove_image = false;
}

function addIngredient(): void {
    form.ingredients.push(emptyIngredient());
}

function removeIngredient(index: number): void {
    if (form.ingredients.length === 1) {
        form.ingredients[0] = emptyIngredient();

        return;
    }

    form.ingredients.splice(index, 1);
}

function addStep(): void {
    form.steps.push(emptyStep());
}

function removeStep(index: number): void {
    if (form.steps.length === 1) {
        form.steps[0] = emptyStep();

        return;
    }

    form.steps.splice(index, 1);
}

function buildFormData(recipe?: Recipe): RecipeFormData {
    if (!recipe) {
        return {
            title: '',
            description: '',
            servings: '',
            prep_minutes: '',
            cook_minutes: '',
            status: 'draft',
            visibility: 'private',
            image: null,
            image_alt: '',
            remove_image: false,
            cookbook_ids: [],
            ingredients: [emptyIngredient()],
            steps: [emptyStep()],
        };
    }

    return {
        title: recipe.title,
        description: recipe.description ?? '',
        servings: recipe.servings?.toString() ?? '',
        prep_minutes: recipe.prep_minutes?.toString() ?? '',
        cook_minutes: recipe.cook_minutes?.toString() ?? '',
        status: recipe.status,
        visibility: recipe.visibility,
        image: null,
        image_alt: recipe.primary_image?.alt ?? '',
        remove_image: false,
        cookbook_ids: recipe.cookbooks.map((cookbook) => cookbook.id),
        ingredients: recipe.ingredients.length
            ? recipe.ingredients.map((ingredient) => ({
                  amount: ingredient.amount ?? '',
                  unit: ingredient.unit ?? '',
                  name: ingredient.name,
                  notes: ingredient.notes ?? '',
              }))
            : [emptyIngredient()],
        steps: recipe.steps.length
            ? recipe.steps.map((step) => ({
                  instruction: step.instruction,
              }))
            : [emptyStep()],
    };
}

function emptyIngredient(): RecipeFormIngredient {
    return {
        amount: '',
        unit: '',
        name: '',
        notes: '',
    };
}

function emptyStep(): RecipeFormStep {
    return {
        instruction: '',
    };
}

function hasIngredientContent(ingredient: RecipeFormIngredient): boolean {
    return [
        ingredient.amount,
        ingredient.unit,
        ingredient.name,
        ingredient.notes,
    ].some((value) => value.trim() !== '');
}

function releaseTemporaryImageUrl(): void {
    if (temporaryImageUrl.value === null) {
        return;
    }

    URL.revokeObjectURL(temporaryImageUrl.value);
    temporaryImageUrl.value = null;
}

onBeforeUnmount(() => {
    releaseTemporaryImageUrl();
});
</script>

<template>
    <form class="space-y-0" @submit.prevent="submit">
        <Card
            class="rounded-none border-x-0 border-t-0 bg-transparent py-10 shadow-none backdrop-blur-none"
        >
            <CardHeader>
                <CardTitle class="font-display text-2xl font-bold"
                    >The essentials</CardTitle
                >
                <CardDescription>
                    Start with the title and a few details so the recipe is easy
                    to scan later.
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="title">Title</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        type="text"
                        placeholder="Weeknight tomato pasta"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Description</Label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="4"
                        class="w-full rounded-xl border border-input bg-card/55 px-3.5 py-3 text-sm transition-[border-color,background-color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:bg-card focus-visible:ring-3 focus-visible:ring-ring/15 aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:bg-input/25"
                        placeholder="Short notes, flavor profile, or when you like to make it"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="servings">Servings</Label>
                        <Input
                            id="servings"
                            v-model="form.servings"
                            type="number"
                            min="1"
                            placeholder="4"
                        />
                        <InputError :message="form.errors.servings" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="prep_minutes">Prep minutes</Label>
                        <Input
                            id="prep_minutes"
                            v-model="form.prep_minutes"
                            type="number"
                            min="0"
                            placeholder="15"
                        />
                        <InputError :message="form.errors.prep_minutes" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="cook_minutes">Cook minutes</Label>
                        <Input
                            id="cook_minutes"
                            v-model="form.cook_minutes"
                            type="number"
                            min="0"
                            placeholder="25"
                        />
                        <InputError :message="form.errors.cook_minutes" />
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="status">Status</Label>
                        <select
                            id="status"
                            v-model="form.status"
                            class="h-11 w-full rounded-xl border border-input bg-card/55 px-3.5 text-sm outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15 dark:bg-input/25"
                        >
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                        <InputError :message="form.errors.status" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="visibility">Visibility</Label>
                        <select
                            id="visibility"
                            v-model="form.visibility"
                            class="h-11 w-full rounded-xl border border-input bg-card/55 px-3.5 text-sm outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15 dark:bg-input/25"
                        >
                            <option value="private">Private</option>
                            <option value="public">Public</option>
                        </select>
                        <InputError :message="form.errors.visibility" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card
            class="rounded-none border-x-0 border-t-0 bg-transparent py-10 shadow-none backdrop-blur-none"
        >
            <CardHeader>
                <CardTitle class="font-display text-2xl font-bold"
                    >A photo worth finding</CardTitle
                >
                <CardDescription>
                    Upload a primary image that can later be reused on public
                    recipe pages and cards.
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-6 lg:grid-cols-[minmax(0,320px)_1fr]">
                <div
                    class="overflow-hidden rounded-[1.5rem] border border-border/70 bg-muted/40"
                >
                    <div
                        class="aspect-[4/3] w-full"
                        :class="
                            imagePreview
                                ? 'bg-background'
                                : 'flex items-center justify-center'
                        "
                    >
                        <img
                            v-if="imagePreview"
                            :src="imagePreview.url"
                            :alt="imagePreviewAlt"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center p-6 text-center text-sm text-muted-foreground"
                        >
                            No image selected yet. Add a cover image to make the
                            recipe easier to scan later.
                        </div>
                    </div>
                </div>

                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label for="image">Primary image</Label>
                        <input
                            id="image"
                            ref="imageInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="flex h-11 w-full rounded-xl border border-input bg-card/55 px-3.5 py-2 text-sm file:mr-3 file:border-0 file:bg-transparent file:p-0 file:text-sm file:font-semibold focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/15"
                            @change="handleImageChange"
                        />
                        <p class="text-sm text-muted-foreground">
                            Use a crisp landscape or square image. Large files
                            are resized in the browser before upload to stay
                            under the current server limit.
                        </p>
                        <p
                            v-if="isPreparingImage"
                            class="text-sm text-muted-foreground"
                        >
                            Preparing image for upload...
                        </p>
                        <p
                            v-else-if="imagePreparationMessage"
                            class="text-sm text-muted-foreground"
                        >
                            {{ imagePreparationMessage }}
                        </p>
                        <InputError :message="form.errors.image" />
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <Button
                            v-if="form.image"
                            type="button"
                            variant="outline"
                            @click="clearSelectedImage"
                        >
                            Clear selection
                        </Button>
                        <Button
                            v-else-if="hasExistingImage && !form.remove_image"
                            type="button"
                            variant="outline"
                            @click="removeCurrentImage"
                        >
                            Remove current image
                        </Button>
                        <Button
                            v-else-if="hasExistingImage && form.remove_image"
                            type="button"
                            variant="outline"
                            @click="restoreCurrentImage"
                        >
                            Keep current image
                        </Button>
                    </div>

                    <p
                        v-if="hasExistingImage && form.remove_image"
                        class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
                    >
                        The current image will be removed when you save this
                        recipe.
                    </p>

                    <div class="grid gap-2">
                        <Label for="image_alt">Alt text</Label>
                        <Input
                            id="image_alt"
                            v-model="form.image_alt"
                            type="text"
                            placeholder="Plated tomato pasta with basil and grated parmesan"
                        />
                        <p class="text-sm text-muted-foreground">
                            Describe what is shown for screen readers. If left
                            blank, the recipe title is used as a fallback.
                        </p>
                        <InputError :message="form.errors.image_alt" />
                    </div>

                    <div v-if="form.progress" class="grid gap-2">
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-[width]"
                                :style="{
                                    width: `${form.progress.percentage}%`,
                                }"
                            />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Uploading {{ form.progress.percentage }}%
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card
            class="rounded-none border-x-0 border-t-0 bg-transparent py-10 shadow-none backdrop-blur-none"
        >
            <CardHeader>
                <CardTitle class="font-display text-2xl font-bold"
                    >File it for later</CardTitle
                >
                <CardDescription>
                    Add this recipe to any number of cookbooks. You can change
                    the selection later.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <InputError :message="form.errors.cookbook_ids" />

                <div
                    v-if="availableCookbooks.length === 0"
                    class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                >
                    No cookbooks yet.
                    <Link
                        :href="CookbookController.create()"
                        class="font-medium text-primary underline underline-offset-4"
                    >
                        Create your first cookbook
                    </Link>
                    to start organizing recipes.
                </div>

                <div v-else class="grid gap-3 md:grid-cols-2">
                    <label
                        v-for="cookbook in availableCookbooks"
                        :key="cookbook.id"
                        :for="`cookbook-${cookbook.id}`"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-border/70 bg-card/45 p-4 text-sm transition-colors hover:bg-secondary/55 has-checked:border-primary/35 has-checked:bg-primary/6"
                    >
                        <input
                            :id="`cookbook-${cookbook.id}`"
                            v-model="form.cookbook_ids"
                            :value="cookbook.id"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border border-input text-primary focus-visible:ring-ring"
                        />
                        <span class="leading-5 font-medium">
                            {{ cookbook.name }}
                        </span>
                    </label>
                </div>
            </CardContent>
        </Card>

        <Card
            class="rounded-none border-x-0 border-t-0 bg-transparent py-10 shadow-none backdrop-blur-none"
        >
            <CardHeader
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <CardTitle class="font-display text-2xl font-bold"
                        >Ingredients</CardTitle
                    >
                    <CardDescription>
                        Add each ingredient as its own row. Keep the names human
                        and readable.
                    </CardDescription>
                </div>
                <Button type="button" variant="outline" @click="addIngredient">
                    <CirclePlus />
                    Add ingredient
                </Button>
            </CardHeader>
            <CardContent class="space-y-4">
                <InputError :message="form.errors.ingredients" />

                <div
                    v-for="(ingredient, index) in form.ingredients"
                    :key="`ingredient-${index}`"
                    class="space-y-4 border-b border-border/75 py-5 last:border-b-0"
                >
                    <div
                        class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
                    >
                        <div
                            class="grid flex-1 gap-4 md:grid-cols-[120px_140px_1fr]"
                        >
                            <div class="grid gap-2">
                                <Label :for="`ingredient-amount-${index}`"
                                    >Amount</Label
                                >
                                <Input
                                    :id="`ingredient-amount-${index}`"
                                    v-model="ingredient.amount"
                                    type="text"
                                    placeholder="1/2"
                                />
                                <InputError
                                    :message="
                                        form.errors[
                                            `ingredients.${index}.amount`
                                        ]
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`ingredient-unit-${index}`"
                                    >Unit</Label
                                >
                                <Input
                                    :id="`ingredient-unit-${index}`"
                                    v-model="ingredient.unit"
                                    type="text"
                                    placeholder="cup"
                                />
                                <InputError
                                    :message="
                                        form.errors[`ingredients.${index}.unit`]
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label :for="`ingredient-name-${index}`"
                                    >Ingredient</Label
                                >
                                <Input
                                    :id="`ingredient-name-${index}`"
                                    v-model="ingredient.name"
                                    type="text"
                                    placeholder="Cherry tomatoes"
                                />
                                <InputError
                                    :message="
                                        form.errors[`ingredients.${index}.name`]
                                    "
                                />
                            </div>
                        </div>

                        <Button
                            type="button"
                            variant="ghost"
                            class="self-start text-muted-foreground"
                            @click="removeIngredient(index)"
                        >
                            <Trash2 />
                            Remove
                        </Button>
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`ingredient-notes-${index}`">Notes</Label>
                        <Input
                            :id="`ingredient-notes-${index}`"
                            v-model="ingredient.notes"
                            type="text"
                            placeholder="finely chopped, room temperature, divided"
                        />
                        <InputError
                            :message="form.errors[`ingredients.${index}.notes`]"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card
            class="rounded-none border-x-0 border-t-0 bg-transparent py-10 shadow-none backdrop-blur-none"
        >
            <CardHeader
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <CardTitle class="font-display text-2xl font-bold"
                        >Method</CardTitle
                    >
                    <CardDescription>
                        Write short instructions in the order you cook them.
                    </CardDescription>
                </div>
                <Button type="button" variant="outline" @click="addStep">
                    <CirclePlus />
                    Add step
                </Button>
            </CardHeader>
            <CardContent class="space-y-4">
                <InputError :message="form.errors.steps" />

                <div
                    v-for="(step, index) in form.steps"
                    :key="`step-${index}`"
                    class="space-y-3 border-b border-border/75 py-5 last:border-b-0"
                >
                    <div class="flex items-center justify-between gap-4">
                        <h3 class="font-display text-xl font-bold text-primary">
                            {{ String(index + 1).padStart(2, '0') }}
                        </h3>
                        <Button
                            type="button"
                            variant="ghost"
                            class="text-muted-foreground"
                            @click="removeStep(index)"
                        >
                            <Trash2 />
                            Remove
                        </Button>
                    </div>

                    <div class="grid gap-2">
                        <Label :for="`step-instruction-${index}`"
                            >Instruction</Label
                        >
                        <textarea
                            :id="`step-instruction-${index}`"
                            v-model="step.instruction"
                            rows="4"
                            class="w-full rounded-xl border border-input bg-card/55 px-3.5 py-3 text-sm leading-6 transition-[border-color,background-color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:bg-card focus-visible:ring-3 focus-visible:ring-ring/15 aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:bg-input/25"
                            placeholder="Heat the olive oil and cook the garlic until fragrant"
                        />
                        <InputError
                            :message="form.errors[`steps.${index}.instruction`]"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <div
            class="sticky bottom-0 z-20 -mx-4 flex flex-col gap-3 border-t border-border/80 bg-background/92 px-4 py-4 backdrop-blur-xl sm:flex-row sm:items-center md:-mx-6 md:px-6"
        >
            <Button
                type="submit"
                :disabled="form.processing || isPreparingImage"
            >
                {{ isPreparingImage ? 'Preparing image...' : submitLabel }}
            </Button>

            <Button variant="outline" as-child>
                <Link :href="cancelHref">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
