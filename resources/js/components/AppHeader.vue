<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookMarked, ChefHat, Menu, Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/composables/useInitials';
import type { BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const auth = computed(() => page.props.auth);
const { isCurrentOrParentUrl } = useCurrentUrl();

const mainNavItems: NavItem[] = [
    {
        title: 'Recipes',
        href: RecipeController.index(),
        icon: ChefHat,
    },
    {
        title: 'Cookbooks',
        href: CookbookController.index(),
        icon: BookMarked,
    },
];
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-border/70 bg-background/90 backdrop-blur-xl"
    >
        <div
            class="mx-auto flex h-16 w-full max-w-[90rem] items-center gap-3 px-4 sm:h-20 sm:px-6 lg:gap-4 lg:px-8"
        >
            <Sheet>
                <SheetTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="-ml-2 lg:hidden"
                        aria-label="Open navigation"
                    >
                        <Menu class="size-5" />
                    </Button>
                </SheetTrigger>
                <SheetContent
                    side="left"
                    class="w-[19rem] border-sidebar-border bg-sidebar p-0 text-sidebar-foreground"
                >
                    <SheetHeader class="border-b border-sidebar-border p-6">
                        <SheetTitle
                            class="text-left font-display text-xl font-bold text-sidebar-foreground"
                        >
                            Cookbook
                        </SheetTitle>
                        <SheetDescription
                            class="text-left text-sidebar-foreground/60"
                        >
                            Your recipes, ready when you are.
                        </SheetDescription>
                    </SheetHeader>

                    <nav class="grid gap-2 p-4">
                        <Link
                            v-for="item in mainNavItems"
                            :key="item.title"
                            :href="item.href"
                            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-colors"
                            :class="
                                isCurrentOrParentUrl(item.href)
                                    ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                    : 'text-sidebar-foreground/70 hover:bg-sidebar-accent/60 hover:text-sidebar-foreground'
                            "
                        >
                            <component :is="item.icon" class="size-4" />
                            {{ item.title }}
                        </Link>
                    </nav>

                    <div class="px-4">
                        <Button as-child class="w-full">
                            <Link :href="RecipeController.create()">
                                <Plus class="size-4" />
                                Add recipe
                            </Link>
                        </Button>
                    </div>
                </SheetContent>
            </Sheet>

            <Link
                :href="RecipeController.index()"
                class="flex h-full shrink-0 items-center transition-opacity hover:opacity-80"
                aria-label="Cookbook home"
            >
                <AppLogo />
            </Link>

            <nav
                class="ml-5 hidden h-10 items-center gap-1 border-l border-border/70 pl-5 lg:flex"
            >
                <Link
                    v-for="item in mainNavItems"
                    :key="item.title"
                    :href="item.href"
                    class="relative flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'bg-secondary/70 text-secondary-foreground'
                            : 'text-muted-foreground hover:bg-card/70 hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    {{ item.title }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <Button as-child class="hidden sm:inline-flex">
                    <Link :href="RecipeController.create()">
                        <Plus class="size-4" />
                        Add recipe
                    </Link>
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-10 rounded-full border border-border/70 bg-card/60 p-1"
                            aria-label="Open account menu"
                        >
                            <Avatar class="size-8">
                                <AvatarImage
                                    v-if="auth.user.avatar"
                                    :src="auth.user.avatar"
                                    :alt="auth.user.name"
                                />
                                <AvatarFallback
                                    class="bg-secondary text-xs font-bold text-secondary-foreground"
                                >
                                    {{ getInitials(auth.user?.name) }}
                                </AvatarFallback>
                            </Avatar>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-60">
                        <UserMenuContent :user="auth.user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <div
            v-if="props.breadcrumbs.length > 1"
            class="border-t border-border/50 bg-card/35"
        >
            <div
                class="mx-auto flex h-10 w-full max-w-[90rem] items-center px-4 text-xs text-muted-foreground sm:px-6 lg:px-8"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
    </header>
</template>
