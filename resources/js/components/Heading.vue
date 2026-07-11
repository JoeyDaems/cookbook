<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mt-3 space-y-1.5'">
        <h2
            :class="
                variant === 'small'
                    ? 'mb-1 font-display text-2xl font-bold tracking-tight'
                    : 'font-display text-5xl font-bold tracking-[-0.045em] sm:text-6xl'
            "
        >
            {{ title }}
        </h2>
        <p
            v-if="description"
            class="max-w-xl text-sm leading-6 text-muted-foreground"
        >
            {{ description }}
        </p>
    </header>
</template>
