<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import CookbookController from '@/actions/App/Http/Controllers/CookbookController';
import RecipeController from '@/actions/App/Http/Controllers/RecipeController';
import ShoppingListController from '@/actions/App/Http/Controllers/ShoppingListController';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
    { title: 'Recipes', href: RecipeController.index() },
    { title: 'Cookbooks', href: CookbookController.index() },
    { title: 'Shopping list', href: ShoppingListController.index() },
];
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur-lg"
    >
        <!-- On phones the nav pills drop to their own row under the logo. -->
        <div
            class="mx-auto flex w-full max-w-[75rem] flex-wrap items-center gap-x-7 gap-y-3 px-4 py-3 sm:px-8 sm:py-4"
        >
            <Link
                :href="RecipeController.index()"
                class="transition-opacity hover:opacity-70"
                aria-label="Cookbook home"
            >
                <AppLogo />
            </Link>

            <nav
                aria-label="Main"
                class="order-last flex w-full gap-1 md:order-none md:w-auto md:flex-1"
            >
                <Link
                    v-for="item in mainNavItems"
                    :key="item.title"
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    class="flex h-10 items-center rounded-full px-4 font-medium transition-colors"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'bg-foreground text-background'
                            : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                    "
                >
                    {{ item.title }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <Button as-child variant="ink" class="max-sm:px-3">
                    <Link
                        :href="RecipeController.create()"
                        aria-label="Add recipe"
                    >
                        <Plus />
                        <span class="hidden sm:inline">Add recipe</span>
                    </Link>
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="rounded-full border border-border bg-muted p-0"
                            aria-label="Open account menu"
                        >
                            <Avatar class="size-full">
                                <AvatarImage
                                    v-if="auth.user.avatar"
                                    :src="auth.user.avatar"
                                    :alt="auth.user.name"
                                />
                                <AvatarFallback
                                    class="bg-muted text-xs font-semibold text-foreground"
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

        <div v-if="props.breadcrumbs.length > 1" class="border-t border-border">
            <div
                class="mx-auto flex h-10 w-full max-w-[75rem] items-center px-4 text-sm text-muted-foreground sm:px-8"
            >
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
    </header>
</template>
