<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Camera,
    Check,
    ChevronLeft,
    ImagePlus,
    Plus,
    Sparkles,
    Timer,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import RecipeImportController from '@/actions/App/Http/Controllers/RecipeImportController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    composeIngredientLine,
    parseIngredientLine,
    splitPastedList,
} from '@/lib/ingredient-line';
import {
    formatFileSize,
    optimizeRecipeImageForUpload,
} from '@/lib/recipe-image-upload';
import { findStepSplit, findVagueAmount } from '@/lib/recipe-review';
import type { VagueAmount } from '@/lib/recipe-review';
import { findStepIngredients, findStepTimers } from '@/lib/recipe-steps';
import { hostOf } from '@/lib/utils';
import type {
    ImportedRecipe,
    RecipeCookbookSummary,
    Recipe,
    RecipeFormData,
    RecipeFormIngredient,
    RecipeFormStep,
} from '@/types';

type Props = {
    recipe?: Recipe;
    /** A recipe read from a link, to start a new recipe from. */
    imported?: ImportedRecipe | null;
    availableCookbooks: RecipeCookbookSummary[];
    /** Whether new recipes can also be read from a photo or pasted text. */
    canReadPhotos?: boolean;
    submitLabel?: string;
};

const props = withDefaults(defineProps<Props>(), {
    recipe: undefined,
    imported: null,
    canReadPhotos: false,
    submitLabel: 'Save recipe',
});

const ACCEPTED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const form = useForm<RecipeFormData>(
    props.recipe
        ? buildFormData(props.recipe)
        : buildImportedFormData(props.imported),
);
const imageInput = ref<HTMLInputElement | null>(null);
const imagePreparationMessage = ref<string | null>(null);
const isPreparingImage = ref(false);
const isDraggingImage = ref(false);
const temporaryImageUrl = ref<string | null>(null);

/**
 * Ingredients are edited as one natural line each ("1½ tbsp olive oil,
 * divided"). The lines are what you see; every edit is parsed into the
 * stored amount, unit, name and notes on the matching form row.
 */
const ingredientLines = ref(
    props.imported?.ingredients.length
        ? [...props.imported.ingredients]
        : form.ingredients.map(composeIngredientLine),
);

/**
 * New recipes can start from a link, a photo of a page, or pasted text: the
 * server reads it and reopens this page filled in.
 */
type ImportMode = 'url' | 'photo' | 'text';

const IMPORT_MODES: Array<{ mode: ImportMode; label: string }> = [
    { mode: 'url', label: 'Link' },
    { mode: 'photo', label: 'Photo' },
    { mode: 'text', label: 'Text' },
];

const importMode = ref<ImportMode>('url');
const importForm = useForm({
    url: '',
    photo: null as File | null,
    text: '',
});

const importedFrom = computed(() => {
    if (props.imported?.read_from === 'photo') {
        return 'your photo';
    }

    if (props.imported?.read_from === 'text') {
        return 'your text';
    }

    return hostOf(props.imported?.source_url ?? null) ?? 'the link';
});

function submitImport(): void {
    const mode = importMode.value;
    const action = {
        url: RecipeImportController.store(),
        photo: RecipeImportController.storePhoto(),
        text: RecipeImportController.storeText(),
    }[mode];

    importForm
        .transform((data) => ({ [mode]: data[mode] }))
        .submit(action.method, action.url);
}

// Photos are shrunk in the browser first, so phone pictures upload quickly.
async function importPhoto(file: File | null): Promise<void> {
    if (file === null) {
        return;
    }

    try {
        importForm.photo = await optimizeRecipeImageForUpload(file);
    } catch {
        importForm.photo = file;
    }

    submitImport();
}

const sourceHost = computed(() => hostOf(form.source_url));
const ingredientInputs = ref<Array<HTMLInputElement | null>>([]);
const stepInputs = ref<Array<HTMLTextAreaElement | null>>([]);
const focusedIngredient = ref<number | null>(null);

const cancelHref = computed(() =>
    props.recipe
        ? RecipeController.show(props.recipe.id)
        : RecipeController.index(),
);

const saveState = computed(() => {
    if (form.processing) {
        return 'Saving…';
    }

    if (form.recentlySuccessful) {
        return 'Saved';
    }

    return form.isDirty ? 'Unsaved changes' : null;
});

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

    if (form.image_url) {
        return { url: form.image_url, alt: imagePreviewAlt.value };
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

const namedIngredients = computed(() =>
    form.ingredients.filter((ingredient) => ingredient.name.trim() !== ''),
);

// What each step picks up as you write it: timers and ingredients it uses.
const stepHints = computed(() =>
    form.steps.map((step) => ({
        timers: findStepTimers(step.instruction),
        ingredients: findStepIngredients(
            step.instruction,
            namedIngredients.value,
        ),
    })),
);

/**
 * An imported recipe gets a once-over: amounts we can't scale ("a glug") and
 * steps that read like two are marked until you pick a fix or wave them off.
 */
const dismissedFlags = ref(new Set<string>());

const ingredientFlags = computed<Array<VagueAmount | null>>(() =>
    form.ingredients.map((ingredient, index) =>
        props.imported &&
        !dismissedFlags.value.has(`ingredient:${ingredientLines.value[index]}`)
            ? findVagueAmount(ingredient)
            : null,
    ),
);

const stepFlags = computed(() =>
    form.steps.map((step) =>
        props.imported && !dismissedFlags.value.has(`step:${step.instruction}`)
            ? findStepSplit(step.instruction)
            : null,
    ),
);

const flagCount = computed(
    () => [...ingredientFlags.value, ...stepFlags.value].filter(Boolean).length,
);

function dismissFlag(key: string): void {
    dismissedFlags.value = new Set(dismissedFlags.value).add(key);
}

function pickAmount(index: number, amount: string, unit: string): void {
    const ingredient = form.ingredients[index];

    ingredient.amount = amount;
    ingredient.unit = unit;
    ingredientLines.value[index] = composeIngredientLine(ingredient);
}

function splitStep(index: number): void {
    const parts = stepFlags.value[index];

    if (parts) {
        form.steps.splice(
            index,
            1,
            { instruction: parts[0] },
            { instruction: parts[1] },
        );
    }
}

function submit(): void {
    const action = props.recipe
        ? RecipeController.update(props.recipe.id)
        : RecipeController.store();

    // Drop blank rows from the form itself (not just the payload) so server
    // errors like `ingredients.2.name` point at the row the user sees.
    dropBlankIngredientRows();
    form.steps = keepAtLeastOne(
        form.steps.filter((step) => step.instruction.trim() !== ''),
        emptyStep,
    );

    form.transform((data) => ({
        ...data,
        image_alt: data.image_alt.trim(),
        ingredients: data.ingredients
            .filter(hasIngredientContent)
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

function dropBlankIngredientRows(): void {
    const kept = form.ingredients
        .map((ingredient, index) => ({
            ingredient,
            line: ingredientLines.value[index] ?? '',
        }))
        .filter(({ ingredient }) => hasIngredientContent(ingredient));

    form.ingredients = keepAtLeastOne(
        kept.map(({ ingredient }) => ingredient),
        emptyIngredient,
    );
    ingredientLines.value = kept.length ? kept.map(({ line }) => line) : [''];
}

function setIngredientLine(index: number, line: string): void {
    ingredientLines.value[index] = line;
    Object.assign(form.ingredients[index], parseIngredientLine(line));
}

/** Inserts rows after `index` and focuses the last one inserted. */
function insertIngredients(index: number, lines: string[]): void {
    form.ingredients.splice(
        index + 1,
        0,
        ...lines.map((line) => ({
            ...emptyIngredient(),
            ...parseIngredientLine(line),
        })),
    );
    ingredientLines.value.splice(index + 1, 0, ...lines);
    focusIngredient(index + lines.length);
}

function removeIngredient(index: number): void {
    if (form.ingredients.length === 1) {
        form.ingredients[0] = emptyIngredient();
        ingredientLines.value = [''];

        return;
    }

    form.ingredients.splice(index, 1);
    ingredientLines.value.splice(index, 1);
}

function handleIngredientEnter(index: number, event: KeyboardEvent): void {
    if (event.isComposing) {
        return;
    }

    event.preventDefault();
    insertIngredients(index, ['']);
}

// Backspace on an empty row removes it and moves up, like a list in a notes app.
function handleIngredientBackspace(index: number, event: KeyboardEvent): void {
    if (ingredientLines.value[index] !== '' || form.ingredients.length === 1) {
        return;
    }

    event.preventDefault();
    removeIngredient(index);
    focusIngredient(Math.max(index - 1, 0));
}

// Pasting several lines splits them into rows instead of one long line.
function handleIngredientPaste(index: number, event: ClipboardEvent): void {
    const lines = splitPastedList(event.clipboardData?.getData('text') ?? '');

    if (lines.length < 2) {
        return;
    }

    event.preventDefault();

    if (ingredientLines.value[index].trim() === '') {
        setIngredientLine(index, lines.shift() ?? '');
    }

    insertIngredients(index, lines);
}

function focusIngredient(index: number): void {
    void nextTick(() => ingredientInputs.value[index]?.focus());
}

function addStep(): void {
    form.steps.push(emptyStep());
    void nextTick(() => stepInputs.value[form.steps.length - 1]?.focus());
}

function removeStep(index: number): void {
    if (form.steps.length === 1) {
        form.steps[0] = emptyStep();

        return;
    }

    form.steps.splice(index, 1);
}

function moveStep(index: number, offset: -1 | 1): void {
    const [step] = form.steps.splice(index, 1);

    form.steps.splice(index + offset, 0, step);
}

// Pasting a numbered method into an empty step splits it into steps.
function handleStepPaste(index: number, event: ClipboardEvent): void {
    const lines = splitPastedList(event.clipboardData?.getData('text') ?? '');

    if (lines.length < 2 || form.steps[index].instruction.trim() !== '') {
        return;
    }

    event.preventDefault();
    form.steps.splice(
        index,
        1,
        ...lines.map((instruction) => ({ instruction })),
    );
}

function handleImageChange(event: Event): void {
    void selectImage((event.target as HTMLInputElement).files?.[0] ?? null);
}

function handleImageDrop(event: DragEvent): void {
    isDraggingImage.value = false;
    const file = event.dataTransfer?.files[0] ?? null;

    if (file !== null && !ACCEPTED_IMAGE_TYPES.includes(file.type)) {
        form.setError('image', 'Use a JPG, PNG or WebP image.');

        return;
    }

    void selectImage(file);
}

async function selectImage(file: File | null): Promise<void> {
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
        form.image_url = '';
        form.remove_image = false;
        temporaryImageUrl.value = URL.createObjectURL(preparedImage);

        if (preparedImage !== file) {
            imagePreparationMessage.value = `Resized for upload: ${formatFileSize(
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
    form.image_url = '';
    form.remove_image = true;
}

function restoreCurrentImage(): void {
    form.remove_image = false;
}

function toggleCookbook(cookbookId: number): void {
    form.cookbook_ids = form.cookbook_ids.includes(cookbookId)
        ? form.cookbook_ids.filter((id) => id !== cookbookId)
        : [...form.cookbook_ids, cookbookId];
}

function buildImportedFormData(
    imported: ImportedRecipe | null,
): RecipeFormData {
    return {
        title: imported?.title ?? '',
        description: imported?.description ?? '',
        notes: '',
        source_url: imported?.source_url ?? '',
        servings: imported?.servings?.toString() ?? '',
        prep_minutes: imported?.prep_minutes?.toString() ?? '',
        cook_minutes: imported?.cook_minutes?.toString() ?? '',
        status: 'draft',
        visibility: 'private',
        image: null,
        image_url: imported?.image_url ?? '',
        image_alt: '',
        remove_image: false,
        cookbook_ids: [],
        ingredients: imported?.ingredients.length
            ? imported.ingredients.map((line) => ({
                  ...emptyIngredient(),
                  ...parseIngredientLine(line),
              }))
            : [emptyIngredient()],
        steps: imported?.steps.length
            ? imported.steps.map((instruction) => ({ instruction }))
            : [emptyStep()],
    };
}

function buildFormData(recipe: Recipe): RecipeFormData {
    return {
        title: recipe.title,
        description: recipe.description ?? '',
        notes: recipe.notes ?? '',
        source_url: recipe.source_url ?? '',
        servings: recipe.servings?.toString() ?? '',
        prep_minutes: recipe.prep_minutes?.toString() ?? '',
        cook_minutes: recipe.cook_minutes?.toString() ?? '',
        status: recipe.status,
        visibility: recipe.visibility,
        image: null,
        image_url: '',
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

function keepAtLeastOne<T>(rows: T[], emptyRow: () => T): T[] {
    return rows.length ? rows : [emptyRow()];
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
    <form class="min-h-svh" @submit.prevent="submit">
        <header
            class="sticky top-0 z-30 border-b border-border bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-18 max-w-[75rem] items-center gap-3 px-4 sm:px-8"
            >
                <Link
                    :href="cancelHref"
                    class="-ml-2 flex h-11 items-center gap-1 rounded-xl px-2 font-medium text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft class="size-5" />
                    <span class="hidden sm:inline">
                        {{ recipe ? 'Back to recipe' : 'Recipes' }}
                    </span>
                    <span class="sm:hidden">Back</span>
                </Link>

                <span class="flex-1" />

                <span
                    role="status"
                    class="hidden text-sm text-muted-foreground md:inline"
                >
                    {{ saveState }}
                </span>

                <div
                    role="radiogroup"
                    aria-label="Status"
                    class="flex rounded-xl bg-muted p-1"
                >
                    <button
                        v-for="option in [
                            { value: 'draft', label: 'Draft' },
                            { value: 'published', label: 'Ready to cook' },
                        ] as const"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="form.status === option.value"
                        class="h-9 rounded-lg px-3 text-sm font-medium whitespace-nowrap transition-colors"
                        :class="
                            form.status === option.value
                                ? 'bg-card shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="form.status = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <Button
                    type="submit"
                    variant="ink"
                    :disabled="form.processing || isPreparingImage"
                >
                    {{ isPreparingImage ? 'Preparing photo…' : submitLabel }}
                </Button>
            </div>
            <div
                v-if="form.progress"
                class="h-0.5 bg-primary transition-[width]"
                :style="{ width: `${form.progress.percentage}%` }"
            />
        </header>

        <div class="mx-auto max-w-[75rem] px-4 pb-24 sm:px-8">
            <p
                v-if="form.hasErrors"
                role="alert"
                class="mt-8 rounded-2xl bg-destructive/8 px-5 py-4 font-medium text-destructive"
            >
                A few things need a look before this can be saved.
            </p>

            <div
                class="grid gap-x-16 gap-y-14 pt-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:pt-14"
            >
                <div class="min-w-0">
                    <div
                        v-if="!recipe"
                        class="mb-10 rounded-3xl border border-border bg-card p-5 sm:p-6"
                    >
                        <template v-if="imported">
                            <p class="flex items-center gap-2 font-medium">
                                <Check class="size-4 text-herb" />
                                Read from {{ importedFrom }}
                            </p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ imported.ingredients.length }} ingredients ·
                                {{ imported.steps.length }} steps.
                                {{
                                    flagCount === 0
                                        ? 'Have a look, tweak anything, then save.'
                                        : `${flagCount === 1 ? 'One thing needs' : `${flagCount} things need`} a quick look — they're marked in yellow.`
                                }}
                            </p>
                        </template>
                        <template v-else>
                            <div
                                class="flex flex-wrap items-center justify-between gap-3"
                            >
                                <p class="flex items-center gap-2 font-medium">
                                    <Sparkles class="size-4" />
                                    Start from something you've got
                                </p>
                                <div
                                    v-if="canReadPhotos"
                                    role="group"
                                    aria-label="Read the recipe from"
                                    class="flex rounded-xl border border-border p-0.5 text-sm"
                                >
                                    <button
                                        v-for="option in IMPORT_MODES"
                                        :key="option.mode"
                                        type="button"
                                        :aria-pressed="
                                            importMode === option.mode
                                        "
                                        class="rounded-[0.6rem] px-3.5 py-1.5 text-muted-foreground transition-colors aria-pressed:bg-foreground aria-pressed:text-background"
                                        @click="importMode = option.mode"
                                    >
                                        {{ option.label }}
                                    </button>
                                </div>
                            </div>

                            <div
                                v-if="importMode === 'url'"
                                class="mt-3 flex gap-2"
                            >
                                <label for="import-url" class="sr-only">
                                    Recipe link
                                </label>
                                <Input
                                    id="import-url"
                                    v-model="importForm.url"
                                    type="url"
                                    inputmode="url"
                                    placeholder="Paste a link: https://"
                                    class="flex-1"
                                    @keydown.enter.prevent="submitImport"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    :disabled="
                                        importForm.processing ||
                                        !importForm.url.trim()
                                    "
                                    @click="submitImport"
                                >
                                    {{
                                        importForm.processing
                                            ? 'Reading…'
                                            : 'Fill it in'
                                    }}
                                </Button>
                            </div>

                            <label
                                v-else-if="importMode === 'photo'"
                                class="mt-3 flex h-24 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-dashed border-input px-4 text-center font-medium text-muted-foreground transition-colors hover:border-foreground/40 hover:text-foreground"
                                :class="
                                    importForm.processing &&
                                    'pointer-events-none animate-pulse'
                                "
                            >
                                <input
                                    type="file"
                                    :accept="ACCEPTED_IMAGE_TYPES.join(',')"
                                    class="sr-only"
                                    :disabled="importForm.processing"
                                    @change="
                                        importPhoto(
                                            ($event.target as HTMLInputElement)
                                                .files?.[0] ?? null,
                                        )
                                    "
                                />
                                <Camera class="size-5" />
                                {{
                                    importForm.processing
                                        ? 'Reading your photo…'
                                        : 'Take or choose a photo of the page'
                                }}
                            </label>

                            <div v-else class="mt-3 flex flex-col gap-2">
                                <label for="import-text" class="sr-only">
                                    Recipe text
                                </label>
                                <textarea
                                    id="import-text"
                                    v-model="importForm.text"
                                    rows="4"
                                    placeholder="Paste a recipe from an email, a note, a message…"
                                    class="field-sizing-content max-h-80 min-h-24 w-full resize-none rounded-xl border border-input bg-transparent px-3 py-2 outline-none focus:border-foreground/40"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="self-start"
                                    :disabled="
                                        importForm.processing ||
                                        !importForm.text.trim()
                                    "
                                    @click="submitImport"
                                >
                                    {{
                                        importForm.processing
                                            ? 'Reading…'
                                            : 'Fill it in'
                                    }}
                                </Button>
                            </div>

                            <InputError
                                :message="importForm.errors[importMode]"
                                class="mt-2"
                            />
                            <p class="mt-2 text-sm text-muted-foreground">
                                {{
                                    importMode === 'url'
                                        ? 'We keep the recipe and skip the life story.'
                                        : 'Handwritten cards work too. Everything lands here for you to check before saving.'
                                }}
                            </p>
                        </template>
                    </div>

                    <label for="title" class="sr-only">Title</label>
                    <textarea
                        id="title"
                        v-model="form.title"
                        rows="1"
                        placeholder="Name your recipe"
                        :aria-invalid="!!form.errors.title"
                        class="field-sizing-content w-full resize-none bg-transparent font-display text-5xl leading-[1.02] tracking-[-0.02em] outline-none placeholder:text-muted-foreground/50 sm:text-[4rem]"
                        @keydown.enter.prevent
                    />
                    <InputError :message="form.errors.title" />

                    <label for="description" class="sr-only">
                        Description
                    </label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="2"
                        placeholder="What makes it good, and when you make it"
                        class="mt-4 field-sizing-content w-full max-w-2xl resize-none bg-transparent text-lg leading-relaxed text-muted-foreground outline-none placeholder:text-muted-foreground/60"
                    />
                    <InputError :message="form.errors.description" />

                    <section
                        aria-labelledby="ingredients-heading"
                        class="mt-14"
                    >
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-b border-border pb-3"
                        >
                            <h2
                                id="ingredients-heading"
                                class="font-display text-[2rem]"
                            >
                                Ingredients
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                One per line, the way you'd say it. Paste a
                                whole list and it splits itself.
                            </p>
                        </div>
                        <InputError
                            :message="form.errors.ingredients"
                            class="mt-3"
                        />

                        <ul>
                            <li
                                v-for="(ingredient, index) in form.ingredients"
                                :key="index"
                                class="group border-b border-border py-1"
                            >
                                <div class="flex items-center gap-2">
                                    <label
                                        :for="`ingredient-${index}`"
                                        class="sr-only"
                                    >
                                        Ingredient {{ index + 1 }}
                                    </label>
                                    <input
                                        :id="`ingredient-${index}`"
                                        :ref="
                                            (element) =>
                                                (ingredientInputs[index] =
                                                    element as HTMLInputElement | null)
                                        "
                                        :value="ingredientLines[index]"
                                        type="text"
                                        autocomplete="off"
                                        :placeholder="
                                            index === 0
                                                ? '2 tbsp olive oil, divided'
                                                : 'Next ingredient'
                                        "
                                        :aria-invalid="
                                            !!form.errors[
                                                `ingredients.${index}.name`
                                            ]
                                        "
                                        class="h-12 min-w-0 flex-1 bg-transparent text-lg outline-none placeholder:text-muted-foreground/60"
                                        @input="
                                            setIngredientLine(
                                                index,
                                                (
                                                    $event.target as HTMLInputElement
                                                ).value,
                                            )
                                        "
                                        @keydown.enter="
                                            handleIngredientEnter(index, $event)
                                        "
                                        @keydown.backspace="
                                            handleIngredientBackspace(
                                                index,
                                                $event,
                                            )
                                        "
                                        @paste="
                                            handleIngredientPaste(index, $event)
                                        "
                                        @focus="focusedIngredient = index"
                                        @blur="focusedIngredient = null"
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        class="text-muted-foreground opacity-100 group-focus-within:opacity-100 group-hover:opacity-100 md:opacity-0"
                                        :aria-label="`Remove ingredient ${index + 1}`"
                                        @click="removeIngredient(index)"
                                    >
                                        <X />
                                    </Button>
                                </div>
                                <p
                                    v-if="
                                        focusedIngredient === index &&
                                        ingredientLines[index].trim()
                                    "
                                    class="flex flex-wrap gap-x-4 gap-y-1 pb-2 text-xs text-muted-foreground"
                                >
                                    <span
                                        v-for="part in [
                                            ['amount', ingredient.amount],
                                            ['unit', ingredient.unit],
                                            ['ingredient', ingredient.name],
                                            ['note', ingredient.notes],
                                        ].filter(([, value]) => value)"
                                        :key="part[0]"
                                    >
                                        {{ part[0] }}
                                        <strong
                                            class="font-semibold text-foreground"
                                        >
                                            {{ part[1] }}
                                        </strong>
                                    </span>
                                    <span class="ml-auto hidden sm:inline">
                                        Enter for the next one
                                    </span>
                                </p>
                                <div
                                    v-if="ingredientFlags[index]"
                                    class="mb-2 rounded-2xl bg-note px-4 py-3 text-note-foreground"
                                >
                                    <p class="text-sm">
                                        No amount we can scale. Pick one, or
                                        keep it as written.
                                    </p>
                                    <div class="mt-2.5 flex flex-wrap gap-2">
                                        <button
                                            v-for="option in ingredientFlags[
                                                index
                                            ]!.options"
                                            :key="option.amount + option.unit"
                                            type="button"
                                            class="h-9 rounded-full border border-note-foreground/25 bg-background px-3.5 text-sm text-foreground transition-colors hover:border-note-foreground/60"
                                            @click="
                                                pickAmount(
                                                    index,
                                                    option.amount,
                                                    option.unit,
                                                )
                                            "
                                        >
                                            {{ option.amount }}
                                            {{ option.unit }}
                                        </button>
                                        <button
                                            type="button"
                                            class="h-9 rounded-full border border-note-foreground/25 px-3.5 text-sm transition-colors hover:border-note-foreground/60"
                                            @click="
                                                dismissFlag(
                                                    `ingredient:${ingredientLines[index]}`,
                                                )
                                            "
                                        >
                                            Keep “{{
                                                ingredientFlags[index]!.written
                                            }}”
                                        </button>
                                    </div>
                                </div>
                                <InputError
                                    :message="
                                        form.errors[
                                            `ingredients.${index}.name`
                                        ] ??
                                        form.errors[
                                            `ingredients.${index}.amount`
                                        ] ??
                                        form.errors[
                                            `ingredients.${index}.unit`
                                        ] ??
                                        form.errors[
                                            `ingredients.${index}.notes`
                                        ]
                                    "
                                    class="pb-2"
                                />
                            </li>
                        </ul>
                        <Button
                            type="button"
                            variant="ghost"
                            class="mt-2 -ml-3 text-muted-foreground"
                            @click="
                                insertIngredients(form.ingredients.length - 1, [
                                    '',
                                ])
                            "
                        >
                            <Plus />
                            Add an ingredient
                        </Button>
                    </section>

                    <section aria-labelledby="method-heading" class="mt-14">
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-b border-border pb-3"
                        >
                            <h2
                                id="method-heading"
                                class="font-display text-[2rem]"
                            >
                                Method
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Ingredients and times are picked up as you
                                write.
                            </p>
                        </div>
                        <InputError :message="form.errors.steps" class="mt-3" />

                        <ol class="mt-6 flex flex-col gap-4">
                            <li
                                v-for="(step, index) in form.steps"
                                :key="index"
                                class="group rounded-2xl border p-4 transition-colors sm:p-5"
                                :class="
                                    stepFlags[index]
                                        ? 'border-note-foreground/20 bg-note'
                                        : 'border-border bg-card focus-within:border-input'
                                "
                            >
                                <div class="flex gap-4">
                                    <span
                                        aria-hidden="true"
                                        class="w-6 shrink-0 font-display text-3xl leading-none text-primary"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                    <label
                                        :for="`step-${index}`"
                                        class="sr-only"
                                    >
                                        Step {{ index + 1 }}
                                    </label>
                                    <textarea
                                        :id="`step-${index}`"
                                        :ref="
                                            (element) =>
                                                (stepInputs[index] =
                                                    element as HTMLTextAreaElement | null)
                                        "
                                        v-model="step.instruction"
                                        rows="2"
                                        :placeholder="
                                            index === 0
                                                ? 'Heat the oil in a large pan over medium-high…'
                                                : 'What happens next?'
                                        "
                                        :aria-invalid="
                                            !!form.errors[
                                                `steps.${index}.instruction`
                                            ]
                                        "
                                        class="field-sizing-content min-h-14 w-full resize-none bg-transparent text-lg leading-relaxed outline-none placeholder:text-muted-foreground/60"
                                        @paste="handleStepPaste(index, $event)"
                                    />
                                </div>

                                <div
                                    class="mt-3 flex flex-wrap items-center gap-2 pl-10"
                                >
                                    <span
                                        v-for="timer in stepHints[index]
                                            ?.timers"
                                        :key="timer.label"
                                        class="inline-flex h-7 items-center gap-1 rounded-full bg-primary/10 px-2.5 text-xs font-medium text-primary"
                                    >
                                        <Timer class="size-3.5" />
                                        {{ timer.label }}
                                    </span>
                                    <span
                                        v-for="used in stepHints[index]
                                            ?.ingredients"
                                        :key="used.name"
                                        class="inline-flex h-7 items-center rounded-full bg-secondary px-2.5 text-xs font-medium text-secondary-foreground"
                                    >
                                        {{ used.name }}
                                    </span>

                                    <span class="flex-1" />

                                    <div
                                        class="flex gap-1 opacity-100 group-focus-within:opacity-100 group-hover:opacity-100 md:opacity-0"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            class="text-muted-foreground"
                                            :disabled="index === 0"
                                            :aria-label="`Move step ${index + 1} up`"
                                            @click="moveStep(index, -1)"
                                        >
                                            <ArrowUp />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            class="text-muted-foreground"
                                            :disabled="
                                                index === form.steps.length - 1
                                            "
                                            :aria-label="`Move step ${index + 1} down`"
                                            @click="moveStep(index, 1)"
                                        >
                                            <ArrowDown />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            class="text-muted-foreground hover:text-destructive"
                                            :aria-label="`Delete step ${index + 1}`"
                                            @click="removeStep(index)"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                </div>
                                <div
                                    v-if="stepFlags[index]"
                                    class="mt-3 flex flex-wrap items-center gap-2 pl-10 text-note-foreground"
                                >
                                    <span class="mr-1 text-sm">
                                        This reads like two steps.
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ink"
                                        size="sm"
                                        class="rounded-full"
                                        @click="splitStep(index)"
                                    >
                                        Split it
                                    </Button>
                                    <button
                                        type="button"
                                        class="h-8 rounded-full border border-note-foreground/25 px-3.5 text-sm transition-colors hover:border-note-foreground/60"
                                        @click="
                                            dismissFlag(
                                                `step:${step.instruction}`,
                                            )
                                        "
                                    >
                                        Leave it
                                    </button>
                                </div>
                                <InputError
                                    :message="
                                        form.errors[
                                            `steps.${index}.instruction`
                                        ]
                                    "
                                    class="mt-2 pl-10"
                                />
                            </li>
                        </ol>

                        <button
                            type="button"
                            class="mt-4 flex h-14 w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-input font-medium text-muted-foreground transition-colors hover:border-foreground/40 hover:text-foreground"
                            @click="addStep"
                        >
                            <Plus class="size-5" />
                            Add a step
                        </button>
                    </section>

                    <section
                        class="mt-14 rounded-3xl bg-note p-6 text-note-foreground sm:p-7"
                    >
                        <label
                            for="notes"
                            class="font-display text-[1.75rem] leading-tight"
                        >
                            Your notes
                        </label>
                        <p class="text-sm opacity-80">
                            Only you see these. Notes from the end of cook mode
                            land here too.
                        </p>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="2"
                            placeholder="Use the big pan, it crisps better…"
                            class="mt-3 field-sizing-content min-h-16 w-full resize-none bg-transparent text-lg leading-relaxed outline-none placeholder:text-note-foreground/50"
                        />
                        <InputError :message="form.errors.notes" />
                    </section>
                </div>

                <aside class="flex flex-col gap-10 lg:pt-3">
                    <div>
                        <p
                            class="mb-3 text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            Photo
                        </p>
                        <input
                            id="image"
                            ref="imageInput"
                            type="file"
                            :accept="ACCEPTED_IMAGE_TYPES.join(',')"
                            class="sr-only"
                            @change="handleImageChange"
                        />

                        <div v-if="imagePreview" class="flex flex-col gap-3">
                            <img
                                :src="imagePreview.url"
                                referrerpolicy="no-referrer"
                                :alt="imagePreviewAlt"
                                class="aspect-[4/3] w-full rounded-2xl object-cover"
                            />
                            <div class="flex gap-2">
                                <Button
                                    as="label"
                                    for="image"
                                    variant="outline"
                                    size="sm"
                                    class="cursor-pointer"
                                >
                                    Replace
                                </Button>
                                <Button
                                    v-if="form.image"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="clearSelectedImage"
                                >
                                    {{
                                        hasExistingImage
                                            ? 'Keep the old one'
                                            : 'Remove'
                                    }}
                                </Button>
                                <Button
                                    v-else
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="removeCurrentImage"
                                >
                                    Remove
                                </Button>
                            </div>
                        </div>

                        <label
                            v-else
                            for="image"
                            class="grid aspect-[4/3] cursor-pointer place-items-center rounded-2xl border border-dashed px-6 text-center transition-colors"
                            :class="
                                isDraggingImage
                                    ? 'border-primary bg-primary/5'
                                    : 'border-input hover:border-foreground/40'
                            "
                            @dragover.prevent="isDraggingImage = true"
                            @dragleave="isDraggingImage = false"
                            @drop.prevent="handleImageDrop"
                        >
                            <span>
                                <ImagePlus
                                    class="mx-auto size-7 text-muted-foreground"
                                />
                                <span class="mt-3 block font-medium">
                                    Add a photo
                                </span>
                                <span
                                    class="mt-1 block text-sm text-muted-foreground"
                                >
                                    Drop it here or tap to choose
                                </span>
                            </span>
                        </label>

                        <p
                            v-if="hasExistingImage && form.remove_image"
                            class="mt-3 text-sm text-muted-foreground"
                        >
                            The photo will be removed when you save.
                            <button
                                type="button"
                                class="font-medium text-foreground underline underline-offset-4"
                                @click="restoreCurrentImage"
                            >
                                Undo
                            </button>
                        </p>
                        <p
                            v-if="isPreparingImage"
                            class="mt-3 text-sm text-muted-foreground"
                        >
                            Preparing photo…
                        </p>
                        <p
                            v-else-if="imagePreparationMessage"
                            class="mt-3 text-sm text-muted-foreground"
                        >
                            {{ imagePreparationMessage }}
                        </p>
                        <InputError :message="form.errors.image" class="mt-2" />

                        <label
                            for="image_alt"
                            class="mt-4 mb-1.5 block text-sm font-medium"
                        >
                            Describe the photo
                        </label>
                        <Input
                            id="image_alt"
                            v-model="form.image_alt"
                            type="text"
                            placeholder="For screen readers"
                        />
                        <InputError :message="form.errors.image_alt" />
                    </div>

                    <div>
                        <p
                            class="mb-3 text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            Timing &amp; servings
                        </p>
                        <div class="grid grid-cols-3 gap-2">
                            <label
                                v-for="field in [
                                    {
                                        key: 'prep_minutes',
                                        label: 'Prep, min',
                                        min: 0,
                                    },
                                    {
                                        key: 'cook_minutes',
                                        label: 'Cook, min',
                                        min: 0,
                                    },
                                    {
                                        key: 'servings',
                                        label: 'Serves',
                                        min: 1,
                                    },
                                ] as const"
                                :key="field.key"
                                class="flex flex-col gap-1.5"
                            >
                                <span class="text-sm text-muted-foreground">
                                    {{ field.label }}
                                </span>
                                <Input
                                    v-model="form[field.key]"
                                    type="number"
                                    inputmode="numeric"
                                    :min="field.min"
                                    class="text-center text-lg"
                                />
                            </label>
                        </div>
                        <InputError
                            :message="
                                form.errors.prep_minutes ??
                                form.errors.cook_minutes ??
                                form.errors.servings
                            "
                            class="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            for="source_url"
                            class="mb-3 block text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            Where it's from
                        </label>
                        <Input
                            id="source_url"
                            v-model="form.source_url"
                            type="url"
                            inputmode="url"
                            placeholder="A link, if there is one"
                        />
                        <a
                            v-if="sourceHost"
                            :href="form.source_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-block text-sm text-muted-foreground underline decoration-border underline-offset-4 hover:text-foreground"
                        >
                            Open {{ sourceHost }}
                        </a>
                        <InputError :message="form.errors.source_url" />
                    </div>

                    <div>
                        <p
                            class="mb-3 text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            Cookbooks
                        </p>
                        <div
                            v-if="availableCookbooks.length"
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                v-for="cookbook in availableCookbooks"
                                :key="cookbook.id"
                                type="button"
                                :aria-pressed="
                                    form.cookbook_ids.includes(cookbook.id)
                                "
                                class="h-10 rounded-full border px-4 font-medium transition-colors"
                                :class="
                                    form.cookbook_ids.includes(cookbook.id)
                                        ? 'border-foreground bg-foreground text-background'
                                        : 'border-input hover:bg-accent'
                                "
                                @click="toggleCookbook(cookbook.id)"
                            >
                                {{ cookbook.name }}
                            </button>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">
                            No cookbooks yet.
                            <Link
                                :href="CookbookController.index()"
                                class="font-medium text-foreground underline underline-offset-4"
                            >
                                Start one
                            </Link>
                            to group recipes you make together.
                        </p>
                        <InputError
                            :message="form.errors.cookbook_ids"
                            class="mt-2"
                        />
                    </div>

                    <div>
                        <p
                            id="visibility-label"
                            class="mb-3 text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            Who can see it
                        </p>
                        <div
                            role="radiogroup"
                            aria-labelledby="visibility-label"
                            class="flex flex-col gap-2"
                        >
                            <label
                                v-for="option in [
                                    {
                                        value: 'private',
                                        label: 'Just me',
                                        hint: 'Only you can open it.',
                                    },
                                    {
                                        value: 'public',
                                        label: 'Public',
                                        hint: 'Can be shared once public pages arrive.',
                                    },
                                ] as const"
                                :key="option.value"
                                class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition-colors has-checked:border-foreground has-focus-visible:ring-3 has-focus-visible:ring-ring/30"
                                :class="
                                    form.visibility === option.value
                                        ? ''
                                        : 'border-border hover:bg-accent'
                                "
                            >
                                <input
                                    v-model="form.visibility"
                                    type="radio"
                                    name="visibility"
                                    :value="option.value"
                                    class="mt-1 size-4 accent-foreground"
                                />
                                <span>
                                    <span class="block font-medium">
                                        {{ option.label }}
                                    </span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                    >
                                        {{ option.hint }}
                                    </span>
                                </span>
                            </label>
                        </div>
                        <InputError
                            :message="form.errors.visibility"
                            class="mt-2"
                        />
                    </div>
                </aside>
            </div>
        </div>
    </form>
</template>
