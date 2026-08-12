<script setup lang="ts">
/**
 * a single placeholder block.
 *
 * the primitive every skeleton is built from. it is `aria-hidden` and carries no
 * text: the surrounding region announces the loading state once, so a screen
 * reader is not made to read out a wall of meaningless boxes.
 */
withDefaults(
    defineProps<{
        /** tailwind width utility, e.g. `w-32` or `w-full`. */
        width?: string;
        /** tailwind height utility. defaults to one line of body text. */
        height?: string;
        /** render as a circle, for avatars and icon wells. */
        circle?: boolean;
    }>(),
    { width: 'w-full', height: 'h-4', circle: false },
);
</script>

<template>
    <div
        class="skeleton"
        :class="[width, height, circle ? 'rounded-full' : '']"
        aria-hidden="true"
    />
</template>
