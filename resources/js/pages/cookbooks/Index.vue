<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import CookbookCover from '@/components/cookbooks/CookbookCover.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { pluralize } from '@/lib/utils';
import type { CookbookFormData, CookbookListItem } from '@/types';

type Props = {
    cookbooks: CookbookListItem[];
};

defineProps<Props>();

// Creating a cookbook only needs a name; recipes are added on its page next.
const form = useForm<CookbookFormData>({ name: '', recipe_ids: [] });

function createCookbook(): void {
    const action = CookbookController.store();

    form.transform((data) => ({ ...data, name: data.name.trim() })).submit(
        action.method,
        action.url,
    );
}
</script>

<template>
    <Head title="Cookbooks" />

    <AppLayout>
        <div class="page-enter px-4 pb-24 sm:px-8">
            <section class="pt-14 pb-12 sm:pt-18">
                <h1
                    class="font-display text-[3.5rem] leading-[0.95] tracking-[-0.02em] sm:text-7xl lg:text-[5.25rem]"
                >
                    Cookbooks
                </h1>
                <p class="mt-4 max-w-xl text-lg text-muted-foreground">
                    Shelves for the way you actually cook. A recipe can live in
                    as many as you like.
                </p>
            </section>

            <div
                class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-x-7 gap-y-11"
            >
                <Link
                    v-for="cookbook in cookbooks"
                    :key="cookbook.id"
                    :href="CookbookController.show(cookbook.id)"
                    class="group flex flex-col gap-3.5 rounded-2xl outline-none focus-visible:ring-3 focus-visible:ring-ring/30"
                >
                    <CookbookCover
                        :cookbook="cookbook"
                        class="transition-transform duration-300 group-hover:-translate-y-1"
                    />
                    <span class="text-sm text-muted-foreground">
                        {{ pluralize(cookbook.recipes_count, 'recipe') }}
                    </span>
                </Link>

                <form
                    class="flex aspect-[3/4] flex-col justify-between rounded-2xl border border-dashed border-input p-5"
                    @submit.prevent="createCookbook"
                >
                    <div>
                        <label
                            for="new-cookbook"
                            class="text-xs font-semibold tracking-[0.08em] text-muted-foreground uppercase"
                        >
                            New cookbook
                        </label>
                        <textarea
                            id="new-cookbook"
                            v-model="form.name"
                            rows="2"
                            placeholder="Summer grilling"
                            :aria-invalid="!!form.errors.name"
                            class="mt-2 field-sizing-content w-full resize-none bg-transparent font-display text-[2rem] leading-[1.05] outline-none placeholder:text-muted-foreground/50"
                            @keydown.enter.prevent="createCookbook"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <Button
                        type="submit"
                        variant="ink"
                        :disabled="form.processing || !form.name.trim()"
                    >
                        Create &amp; add recipes
                    </Button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
