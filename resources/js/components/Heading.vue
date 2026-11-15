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
    <header>
        <h2
            :class="
                variant === 'small'
                    ? 'font-display text-[1.75rem] leading-tight'
                    : 'font-display text-5xl leading-[0.95] tracking-[-0.02em] sm:text-6xl'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="mt-1 max-w-xl text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
