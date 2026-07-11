<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpenCheck, Sparkles, UtensilsCrossed } from 'lucide-vue-next';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="grid min-h-svh bg-background lg:grid-cols-[1.18fr_0.82fr]">
        <section
            class="relative hidden min-h-svh overflow-hidden bg-[#1f281f] lg:flex lg:flex-col lg:justify-between"
        >
            <img
                src="/images/cookbook-auth-hero.webp"
                alt="A handwritten recipe notebook beside a bowl of tomato pasta in a warm kitchen"
                class="absolute inset-0 h-full w-full object-cover object-center"
            />
            <div
                class="absolute inset-0 bg-[linear-gradient(90deg,rgba(14,20,14,0.88)_0%,rgba(14,20,14,0.58)_46%,rgba(14,20,14,0.08)_100%)]"
            />
            <div
                class="absolute inset-0 bg-[linear-gradient(0deg,rgba(13,17,13,0.76)_0%,transparent_44%,rgba(13,17,13,0.2)_100%)]"
            />

            <div class="relative z-10 p-10 xl:p-14">
                <Link
                    :href="home()"
                    class="inline-flex items-center gap-3 text-white"
                >
                    <span
                        class="flex size-11 items-center justify-center rounded-xl bg-white text-[#20281f]"
                    >
                        <AppLogoIcon class="size-6" />
                    </span>
                    <span class="font-display text-2xl font-bold"
                        >Cookbook</span
                    >
                </Link>
            </div>

            <div class="relative z-10 max-w-2xl p-10 text-white xl:p-14">
                <p
                    class="mb-5 text-xs font-bold tracking-[0.24em] text-white/65 uppercase"
                >
                    A better home for your cooking
                </p>
                <h1
                    class="max-w-xl font-display text-5xl leading-[0.98] font-bold tracking-[-0.045em] xl:text-7xl"
                >
                    Keep the recipes you actually make.
                </h1>
                <p class="mt-6 max-w-lg text-base leading-7 text-white/72">
                    Capture the details, organize family favorites, and cook
                    without digging through notes, screenshots, or browser tabs.
                </p>

                <div class="mt-9 flex flex-wrap gap-x-7 gap-y-3 text-sm">
                    <span class="inline-flex items-center gap-2 text-white/80">
                        <UtensilsCrossed class="size-4 text-[#f08b6f]" />
                        Cook-friendly recipes
                    </span>
                    <span class="inline-flex items-center gap-2 text-white/80">
                        <BookOpenCheck class="size-4 text-[#f08b6f]" />
                        Personal collections
                    </span>
                </div>
            </div>
        </section>

        <section
            class="relative flex min-h-svh items-center justify-center p-5 sm:p-10"
        >
            <div
                class="pointer-events-none absolute top-0 right-0 size-64 rounded-full bg-accent/30 blur-3xl"
            />
            <div class="page-enter relative w-full max-w-md">
                <Link
                    :href="home()"
                    class="mb-12 inline-flex items-center gap-3 lg:hidden"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-xl bg-foreground text-background"
                    >
                        <AppLogoIcon class="size-5" />
                    </span>
                    <span class="font-display text-xl font-bold">Cookbook</span>
                </Link>

                <div class="mb-9 space-y-3">
                    <span
                        class="inline-flex items-center gap-2 text-xs font-bold tracking-[0.2em] text-primary uppercase"
                    >
                        <Sparkles class="size-3.5" />
                        Welcome home
                    </span>
                    <h1
                        class="font-display text-4xl leading-tight font-bold tracking-[-0.04em] text-foreground"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="max-w-sm text-sm leading-6 text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>
        </section>
    </main>
</template>
