<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { home } from '@/routes';

/**
 * The frame for login, sign-up and the other account screens: a drawn plate
 * on the left (wide screens only) and the form on the right. Pass a plain
 * `title`, or use the `title` slot when part of it should be italic.
 */
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh bg-background">
        <div
            aria-hidden="true"
            class="relative hidden flex-[1_1_30rem] place-items-center overflow-hidden bg-[#f3d9cf] text-[#1b1b18] lg:grid dark:bg-[#2b1f1a] dark:text-[#f3efe6]"
        >
            <AppLogo class="absolute top-10 left-12" />
            <div
                class="grid aspect-square w-[min(22rem,70%)] place-items-center rounded-full bg-[#fffdf8] shadow-[0_50px_70px_-40px_rgb(60_30_10/0.6),inset_0_0_0_18px_#f6f1e6]"
            >
                <div
                    class="aspect-square w-2/3 rounded-full bg-[radial-gradient(circle_at_30%_34%,#3e7b3a_0_6%,transparent_7%),radial-gradient(circle_at_62%_26%,#3e7b3a_0_4%,transparent_5%),radial-gradient(circle_at_56%_58%,#f7eedc_0_16%,transparent_17%),radial-gradient(circle_at_30%_66%,#e9b44c_0_7%,transparent_8%),radial-gradient(circle_at_74%_70%,#e9b44c_0_6%,transparent_7%),#d9452b]"
                />
            </div>
            <div
                class="absolute -right-16 -bottom-16 grid size-56 place-items-center rounded-full bg-[#fffdf8] shadow-[inset_0_0_0_12px_#f6f1e6]"
            >
                <div class="size-3/5 rounded-full bg-[#7fb069]" />
            </div>
        </div>

        <main
            class="flex flex-[1_1_28rem] items-center justify-center px-5 py-14 sm:px-8"
        >
            <div class="page-enter w-full max-w-sm">
                <Link :href="home()" class="mb-12 inline-block lg:hidden">
                    <AppLogo />
                </Link>

                <h1
                    class="font-display text-[2.75rem] leading-[1.02] tracking-[-0.01em]"
                >
                    <slot name="title">{{ title }}</slot>
                </h1>
                <p
                    v-if="description"
                    class="mt-3 text-lg text-muted-foreground"
                >
                    {{ description }}
                </p>

                <div class="mt-9">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
