<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 48 48"
        :class="className"
        v-bind="$attrs"
    >
        <path
            d="M15 7.5H32.5C36.642 7.5 40 10.858 40 15V33C40 37.142 36.642 40.5 32.5 40.5H15C10.858 40.5 7.5 37.142 7.5 33V15C7.5 10.858 10.858 7.5 15 7.5Z"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linejoin="round"
        />
        <path
            d="M16.5 7.5V40.5"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linecap="round"
        />
        <path
            d="M27 7.5V16L24 13.75L21 16V7.5"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <path
            d="M20.5 28.5H33.5"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linecap="round"
        />
        <path
            d="M21.5 28.5C22.227 24.781 25.489 22 29 22C32.511 22 35.773 24.781 36.5 28.5"
            fill="none"
            stroke="currentColor"
            stroke-width="3"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <circle cx="29" cy="19.5" r="1.5" fill="currentColor" />
    </svg>
</template>
