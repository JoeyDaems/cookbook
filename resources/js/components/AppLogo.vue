<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <span class="flex items-center gap-3">
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-foreground text-background shadow-sm sm:size-10"
        >
            <AppLogoIcon class="size-5" />
        </span>
        <span class="hidden min-w-0 leading-none sm:block">
            <span
                class="block font-display text-xl leading-[0.95] font-bold tracking-[-0.035em]"
            >
                Cookbook
            </span>
            <span
                class="mt-1.5 block text-[0.58rem] leading-none font-bold tracking-[0.19em] text-muted-foreground uppercase"
            >
                Made to cook from
            </span>
        </span>
    </span>
</template>
