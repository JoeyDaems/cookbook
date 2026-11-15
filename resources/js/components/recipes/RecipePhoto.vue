<script setup lang="ts">
import { computed } from 'vue';
import type { RecipePrimaryImage } from '@/types';

/**
 * A recipe's cover photo, or — when it has none — an overhead "plate" drawn in
 * a colour picked from the recipe id, so the library never shows empty boxes.
 * Size it from the outside (aspect ratio, width, rounding).
 */
type Props = {
    image: RecipePrimaryImage | null;
    seed: number;
    useThumbnail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    useThumbnail: false,
});

const PLATES = [
    { tile: '#f3d9cf', food: '#d9452b', garnish: '#3e7b3a' },
    { tile: '#efe3c8', food: '#c98a3b', garnish: '#6b4a1f' },
    { tile: '#dce5d3', food: '#e6daba', garnish: '#4f7a3a' },
    { tile: '#d6e8df', food: '#7fb069', garnish: '#f2e9d8' },
    { tile: '#eadbc8', food: '#9a5b2e', garnish: '#e9c98f' },
    { tile: '#eef0cf', food: '#e9d78e', garnish: '#6fa34b' },
];

const plate = computed(() => {
    const { tile, food, garnish } =
        PLATES[Math.abs(props.seed) % PLATES.length];

    return {
        tile,
        food: [
            `radial-gradient(circle at 32% 36%, ${garnish} 0 7%, transparent 8%)`,
            `radial-gradient(circle at 63% 28%, ${garnish} 0 5%, transparent 6%)`,
            `radial-gradient(circle at 60% 66%, ${garnish} 0 8%, transparent 9%)`,
            `radial-gradient(circle at 36% 70%, rgb(255 255 255 / 0.35) 0 6%, transparent 7%)`,
            food,
        ].join(', '),
    };
});
</script>

<template>
    <div class="relative overflow-hidden">
        <img
            v-if="image"
            :src="useThumbnail ? image.thumb_url : image.url"
            :alt="image.alt"
            :width="image.width"
            :height="image.height"
            loading="lazy"
            class="absolute inset-0 size-full object-cover"
        />
        <div
            v-else
            aria-hidden="true"
            class="absolute inset-0 grid place-items-center"
            :style="{ background: plate.tile }"
        >
            <div
                class="grid aspect-square w-[62%] max-w-[26rem] place-items-center rounded-full bg-[#fffdf8] shadow-[0_22px_40px_-22px_rgb(60_30_10/0.55),inset_0_0_0_0.6rem_#f6f1e6]"
            >
                <div
                    class="aspect-square w-[64%] rounded-full"
                    :style="{ background: plate.food }"
                />
            </div>
        </div>
    </div>
</template>
