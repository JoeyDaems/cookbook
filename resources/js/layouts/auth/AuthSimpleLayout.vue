<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="relative min-h-svh overflow-hidden bg-background">
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_left,color-mix(in_srgb,var(--color-primary)_26%,transparent),transparent_38%),radial-gradient(circle_at_bottom_right,color-mix(in_srgb,var(--color-accent)_30%,transparent),transparent_32%)]"
        />

        <div
            class="relative mx-auto grid min-h-svh w-full max-w-7xl lg:grid-cols-[minmax(0,1fr)_28rem]"
        >
            <div
                class="hidden min-h-svh flex-col justify-between border-r border-border/50 px-8 py-10 lg:flex xl:px-12"
            >
                <div class="max-w-lg space-y-10">
                    <Link :href="home()" class="inline-flex items-center gap-3">
                        <div
                            class="flex size-11 items-center justify-center rounded-2xl border border-border/70 bg-card/90 text-foreground"
                        >
                            <AppLogoIcon class="size-6 fill-current" />
                        </div>
                        <div class="space-y-1">
                            <p
                                class="text-[0.68rem] font-semibold tracking-[0.22em] text-muted-foreground uppercase"
                            >
                                Cookbook
                            </p>
                            <p class="text-sm text-muted-foreground">
                                Recipe library and collection workspace
                            </p>
                        </div>
                    </Link>

                    <div class="space-y-5">
                        <p
                            class="text-[0.72rem] font-semibold tracking-[0.24em] text-muted-foreground uppercase"
                        >
                            Keep the kitchen organized
                        </p>
                        <h1
                            class="max-w-md text-4xl leading-tight font-semibold tracking-tight text-foreground xl:text-5xl"
                        >
                            Recipes, cookbooks, and edits in one calmer place.
                        </h1>
                        <p
                            class="max-w-md text-base leading-7 text-muted-foreground"
                        >
                            Capture dishes, group them into collections, and
                            come back to the details without searching through
                            clutter.
                        </p>
                    </div>

                    <dl class="grid gap-5 text-sm text-muted-foreground">
                        <div class="grid gap-1 border-l border-border/70 pl-4">
                            <dt class="font-medium text-foreground">
                                Faster scanning
                            </dt>
                            <dd>
                                Keep recipe status, timing, and cookbook
                                placement visible at a glance.
                            </dd>
                        </div>
                        <div class="grid gap-1 border-l border-border/70 pl-4">
                            <dt class="font-medium text-foreground">
                                Cleaner editing
                            </dt>
                            <dd>
                                Draft now, refine later, and keep the structure
                                readable when you return.
                            </dd>
                        </div>
                        <div class="grid gap-1 border-l border-border/70 pl-4">
                            <dt class="font-medium text-foreground">
                                Reusable collections
                            </dt>
                            <dd>
                                Build cookbook sets without duplicating the
                                original recipe.
                            </dd>
                        </div>
                    </dl>
                </div>

                <p class="max-w-sm text-sm leading-6 text-muted-foreground">
                    Sign in to continue where you left off, whether you were
                    refining a draft or planning your next collection.
                </p>
            </div>

            <div class="flex min-h-svh items-center justify-center p-6 md:p-10">
                <div class="w-full max-w-md">
                    <div
                        class="rounded-[2rem] border border-border/60 bg-background/82 p-6 backdrop-blur-xl sm:p-8"
                    >
                        <div class="mb-8 flex flex-col gap-5">
                            <div
                                class="flex items-center justify-between lg:hidden"
                            >
                                <Link
                                    :href="home()"
                                    class="inline-flex items-center gap-3"
                                >
                                    <div
                                        class="flex size-10 items-center justify-center rounded-2xl border border-border/70 bg-card/90 text-foreground"
                                    >
                                        <AppLogoIcon
                                            class="size-5 fill-current"
                                        />
                                    </div>
                                    <span class="text-sm font-medium">
                                        Cookbook
                                    </span>
                                </Link>
                            </div>

                            <div class="space-y-2">
                                <p
                                    class="text-[0.68rem] font-semibold tracking-[0.22em] text-muted-foreground uppercase"
                                >
                                    Welcome back
                                </p>
                                <h1
                                    class="text-2xl font-semibold tracking-tight"
                                >
                                    {{ title }}
                                </h1>
                                <p
                                    v-if="description"
                                    class="text-sm leading-6 text-muted-foreground"
                                >
                                    {{ description }}
                                </p>
                            </div>
                        </div>

                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
