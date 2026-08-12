<script setup lang="ts">
/**
 * dashboard page header: title, optional description, action slot.
 */
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-5">
        <div class="min-w-0">
            <h1 class="text-h2 text-ink-900">{{ title }}</h1>
            <p v-if="description" class="mt-1.5 text-body text-ink-500">
                {{ description }}
            </p>
        </div>

        <!-- actions get a row of their own on a phone. sharing the title's row
             meant a shrink-0 action group (date pickers, "Tulis konten") set a
             floor the header could not go below, and the page scrolled sideways.
             they also wrap: a screen with three or more actions would otherwise
             push the last one past the right edge on a narrow phone. -->
        <div
            class="flex w-full shrink-0 flex-wrap items-center gap-2 sm:w-auto"
        >
            <slot name="actions" />
        </div>
    </div>
</template>
