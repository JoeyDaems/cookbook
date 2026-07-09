<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-sidebar-border/60 bg-background/70 px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-3">
            <SidebarTrigger
                class="-ml-1 rounded-full border border-border/60 bg-background/80 shadow-none"
            />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <div class="min-w-0 space-y-0.5">
                    <p
                        class="text-[0.68rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                    >
                        Kitchen workspace
                    </p>
                    <Breadcrumbs :breadcrumbs="breadcrumbs" />
                </div>
            </template>
        </div>
    </header>
</template>
