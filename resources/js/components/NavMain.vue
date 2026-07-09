<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
}>();

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Workspace</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    size="lg"
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                    class="h-auto min-h-14 rounded-2xl border border-transparent px-3 py-3 data-[active=true]:border-sidebar-border/80 data-[active=true]:bg-background/80"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate font-medium">
                                {{ item.title }}
                            </span>
                            <span
                                v-if="item.description"
                                class="mt-0.5 truncate text-xs text-sidebar-foreground/70 group-data-[collapsible=icon]:hidden"
                            >
                                {{ item.description }}
                            </span>
                        </span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
