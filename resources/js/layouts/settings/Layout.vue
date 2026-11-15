<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import AppLayout from '@/layouts/AppLayout.vue';
import { toUrl } from '@/lib/utils';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editKitchen } from '@/routes/kitchen';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

/**
 * The frame for every settings page: the app header, a "Settings" title and
 * a section nav. Pages fill the slot with one card per topic.
 */
const sections = [
    { title: 'Profile', href: editProfile() },
    { title: 'Kitchen', href: editKitchen() },
    { title: 'Appearance', href: editAppearance() },
    { title: 'Security', href: editSecurity() },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <AppLayout>
        <div class="page-enter px-4 pb-24 sm:px-8">
            <h1
                class="pt-14 pb-10 font-display text-[3.5rem] leading-[0.95] tracking-[-0.02em] sm:pt-18 sm:text-7xl"
            >
                Settings
            </h1>

            <div class="flex flex-col gap-8 lg:flex-row lg:gap-16">
                <nav
                    aria-label="Settings"
                    class="-mx-4 flex shrink-0 gap-1 overflow-x-auto px-4 lg:mx-0 lg:w-48 lg:flex-col lg:px-0"
                >
                    <Link
                        v-for="section in sections"
                        :key="toUrl(section.href)"
                        :href="section.href"
                        :aria-current="
                            isCurrentOrParentUrl(section.href)
                                ? 'page'
                                : undefined
                        "
                        class="flex h-11 shrink-0 items-center rounded-xl px-4 font-medium text-muted-foreground transition-colors hover:text-foreground aria-[current=page]:bg-foreground aria-[current=page]:text-background"
                    >
                        {{ section.title }}
                    </Link>
                    <Link
                        :href="logout()"
                        as="button"
                        class="flex h-11 shrink-0 items-center gap-2 rounded-xl px-4 font-medium text-muted-foreground transition-colors hover:text-foreground lg:mt-4"
                        @click="router.flushAll()"
                    >
                        <LogOut class="size-4" />
                        Log out
                    </Link>
                </nav>

                <div class="flex max-w-2xl min-w-0 flex-1 flex-col gap-6">
                    <slot />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
