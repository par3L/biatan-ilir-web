<script setup lang="ts">
/**
 * the shell every `auth/*` page renders inside.
 *
 * a thin indirection on purpose: `app.ts` names this one layout for the whole
 * auth area, and swapping the presentation underneath — a split screen, a card,
 * something else — is a change to this file alone rather than to the router.
 */
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description">
        <slot />
    </AuthLayout>
</template>
