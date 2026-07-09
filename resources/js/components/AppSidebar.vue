<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen, NotebookPen, Plus } from 'lucide-vue-next';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Button } from '@/components/ui/button';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Cookbooks',
        description: 'Collections for menus, projects, and repeatable sets.',
        href: CookbookController.index(),
        icon: BookOpen,
    },
    {
        title: 'Recipes',
        description:
            'Your working library with drafts, edits, and published dishes.',
        href: RecipeController.index(),
        icon: NotebookPen,
    },
];

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader class="gap-4 px-3 py-4">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="RecipeController.index()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>

            <div class="grid gap-2 group-data-[collapsible=icon]:hidden">
                <Button as-child class="w-full justify-between">
                    <Link :href="RecipeController.create()">
                        New recipe
                        <Plus class="size-4" />
                    </Link>
                </Button>
                <Button
                    variant="outline"
                    as-child
                    class="w-full justify-between bg-background/70"
                >
                    <Link :href="CookbookController.create()">
                        New cookbook
                        <Plus class="size-4" />
                    </Link>
                </Button>
            </div>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
