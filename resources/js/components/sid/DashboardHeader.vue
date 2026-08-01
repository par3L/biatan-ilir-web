<script setup lang="ts">
/**
 * Dashboard page header: title, optional description, action slot.
 */
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-h2 text-ink-900">{{ title }}</h1>
            <p v-if="description" class="mt-1.5 text-body text-ink-500">
                {{ description }}
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
