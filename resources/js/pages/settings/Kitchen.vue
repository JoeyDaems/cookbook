<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import KitchenController from '@/actions/App/Http/Controllers/Settings/KitchenController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

type Props = {
    staples: string[];
};

const props = defineProps<Props>();

// One tap to add the usual suspects.
const SUGGESTIONS = [
    'salt',
    'black pepper',
    'olive oil',
    'butter',
    'garlic',
    'sugar',
    'plain flour',
    'chilli flakes',
];

const newStaple = ref('');
const error = ref<string | undefined>();

const suggestions = computed(() =>
    SUGGESTIONS.filter((suggestion) => !props.staples.includes(suggestion)),
);

// Every change saves straight away; the chips update before the server answers.
function save(staples: string[]): void {
    const action = KitchenController.update();

    error.value = undefined;
    router.visit(action.url, {
        method: action.method,
        data: { staples },
        preserveScroll: true,
        optimistic: () => ({ staples }),
        onError: (errors) => {
            error.value = Object.values(errors)[0];
        },
    });
}

function add(staple: string): void {
    const cleaned = staple.trim().toLowerCase();

    if (cleaned && !props.staples.includes(cleaned)) {
        save([...props.staples, cleaned]);
    }

    newStaple.value = '';
}

function remove(staple: string): void {
    save(props.staples.filter((item) => item !== staple));
}
</script>

<template>
    <SettingsLayout>
        <Head title="Kitchen settings" />

        <section
            class="flex flex-col gap-6 rounded-3xl border border-border bg-card p-6 sm:p-8"
        >
            <Heading
                variant="small"
                title="Staples you always have"
                description="Left off your shopping list when you add a recipe. You can still add them anyway."
            />

            <ul class="flex flex-wrap gap-2">
                <li
                    v-for="staple in staples"
                    :key="staple"
                    class="flex h-9 items-center gap-1 rounded-full bg-secondary pr-1 pl-3.5 text-sm text-secondary-foreground"
                >
                    {{ staple }}
                    <button
                        type="button"
                        :aria-label="`Remove ${staple}`"
                        class="grid size-7 place-items-center rounded-full hover:bg-foreground/10"
                        @click="remove(staple)"
                    >
                        <X class="size-4" />
                    </button>
                </li>
                <li>
                    <form @submit.prevent="add(newStaple)">
                        <label for="new-staple" class="sr-only">
                            Add a staple
                        </label>
                        <input
                            id="new-staple"
                            v-model="newStaple"
                            type="text"
                            autocomplete="off"
                            maxlength="50"
                            placeholder="+ Add"
                            class="h-9 w-32 rounded-full border border-dashed border-input bg-transparent px-3.5 text-sm outline-none placeholder:text-muted-foreground focus:w-48 focus:border-foreground/40"
                        />
                    </form>
                </li>
            </ul>
            <InputError :message="error" class="-mt-3" />

            <div v-if="suggestions.length" class="flex flex-col gap-2">
                <p class="text-sm text-muted-foreground">Common ones</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="suggestion in suggestions"
                        :key="suggestion"
                        type="button"
                        class="flex h-9 items-center gap-1 rounded-full border border-border px-3 text-sm text-muted-foreground transition-colors hover:border-foreground/40 hover:text-foreground"
                        @click="add(suggestion)"
                    >
                        <Plus class="size-3.5" />
                        {{ suggestion }}
                    </button>
                </div>
            </div>
        </section>
    </SettingsLayout>
</template>
