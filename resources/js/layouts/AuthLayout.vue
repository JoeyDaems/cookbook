<script setup lang="ts">
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description">
        <template v-if="$slots.title" #title>
            <slot name="title" />
        </template>
        <slot />
    </AuthLayout>
</template>
