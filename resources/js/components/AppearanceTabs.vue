<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

// Each option shows a tiny page in its colours; "system" is split in half.
const options = [
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
    { value: 'system', label: 'Match my device' },
] as const;
</script>

<template>
    <div
        role="radiogroup"
        aria-label="Theme"
        class="grid grid-cols-1 gap-3 sm:grid-cols-3"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="appearance === option.value"
            class="flex flex-col gap-3 rounded-2xl border p-3 text-left font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/30"
            :class="
                appearance === option.value
                    ? 'border-foreground'
                    : 'border-border hover:bg-accent'
            "
            @click="updateAppearance(option.value)"
        >
            <span
                aria-hidden="true"
                class="relative flex h-20 overflow-hidden rounded-xl border border-border"
            >
                <span
                    v-if="option.value !== 'dark'"
                    class="flex flex-1 items-end bg-[#fbfaf6] p-2.5"
                >
                    <span
                        class="font-display text-2xl leading-none text-[#1b1b18]"
                    >
                        Aa
                    </span>
                    <span
                        class="mb-1 ml-auto size-3 rounded-full bg-[#b83a1e]"
                    />
                </span>
                <span
                    v-if="option.value !== 'light'"
                    class="flex flex-1 items-end bg-[#141411] p-2.5"
                >
                    <span
                        class="font-display text-2xl leading-none text-[#f3efe6]"
                    >
                        Aa
                    </span>
                    <span
                        class="mb-1 ml-auto size-3 rounded-full bg-[#e46a4c]"
                    />
                </span>
            </span>
            <span class="px-1">{{ option.label }}</span>
        </button>
    </div>
</template>
