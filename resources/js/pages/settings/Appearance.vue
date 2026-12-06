<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
</script>

<template>
    <SettingsLayout>
        <Head title="Appearance settings" />

        <section
            class="flex flex-col gap-6 rounded-3xl border border-border bg-card p-6 sm:p-8"
        >
            <Heading
                variant="small"
                title="Appearance"
                description="Dark mode is easier on the eyes in a dim kitchen."
            />
            <AppearanceTabs />
        </section>
    </SettingsLayout>
</template>
