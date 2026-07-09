<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-2xl border border-sidebar-border/70 bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <AppLogoIcon
            class="size-5 fill-current text-sidebar-primary-foreground"
        />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span
            class="mb-0.5 truncate leading-tight font-semibold tracking-[0.08em] uppercase"
            >Cookbook</span
        >
    </div>
</template>
