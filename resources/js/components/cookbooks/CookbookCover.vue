<script setup lang="ts">
import { computed } from 'vue';
import RecipePhoto from '@/components/recipes/RecipePhoto.vue';
import type { CookbookListItem } from '@/types';

/**
 * A cookbook drawn as a cloth-bound book: a colour picked from its id, its
 * name in the serif, and a few round "plates" from the recipes inside.
 * Size it from the outside; it keeps a 3:4 book shape.
 */
type Props = {
    cookbook: Pick<
        CookbookListItem,
        'id' | 'name' | 'recipes_count' | 'cover_images'
    >;
};

const props = defineProps<Props>();

const CLOTHS = [
    { background: '#2f4a3a', foreground: '#f6f1e6' },
    { background: '#b83a1e', foreground: '#fff6ee' },
    { background: '#e9c98f', foreground: '#2a2116' },
    { background: '#22324a', foreground: '#eef1f6' },
    { background: '#5b2a45', foreground: '#f7eef3' },
];

const PLATE_COUNT = 3;

const cloth = computed(
    () => CLOTHS[Math.abs(props.cookbook.id) % CLOTHS.length],
);

// Real photos first, then drawn plates for recipes without one.
const plates = computed(() =>
    Array.from(
        { length: Math.min(props.cookbook.recipes_count, PLATE_COUNT) },
        (_, index) => props.cookbook.cover_images[index] ?? null,
    ),
);
</script>

<template>
    <div
        class="relative flex aspect-[3/4] flex-col justify-between overflow-hidden rounded-l-md rounded-r-2xl p-5 shadow-[inset_6px_0_0_rgb(0_0_0/0.12),0_18px_36px_-24px_rgb(40_30_10/0.6)]"
        :style="{
            backgroundColor: cloth.background,
            color: cloth.foreground,
        }"
    >
        <span class="font-display text-[2rem] leading-[1.05] text-balance">
            {{ cookbook.name }}
        </span>
        <span v-if="plates.length" aria-hidden="true" class="flex">
            <RecipePhoto
                v-for="(image, index) in plates"
                :key="index"
                :image="image"
                :seed="cookbook.id + index"
                use-thumbnail
                class="-mr-3 size-14 rounded-full ring-3"
                :style="{ '--tw-ring-color': cloth.background }"
            />
        </span>
    </div>
</template>
