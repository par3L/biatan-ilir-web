<script setup lang="ts">
/**
 * photograph slot for content cards.
 *
 * the design system asks for real, locally shot photography. until the office
 * supplies it, this falls back to the village motif over a teal duotone rather
 * than a stock photo or a broken image — an honest placeholder that still looks
 * deliberate (design system §5).
 */
withDefaults(
    defineProps<{
        src?: string | null;
        alt: string;
        ratio?: string;
    }>(),
    { src: null, ratio: 'aspect-[16/10]' },
);
</script>

<template>
    <div
        class="relative w-full overflow-hidden rounded-lg bg-brand-900"
        :class="ratio"
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            loading="lazy"
            decoding="async"
            class="size-full object-cover"
        />

        <template v-else>
            <div
                class="size-full bg-gradient-to-br from-brand-900 via-brand-800 to-brand-500"
                aria-hidden="true"
            />
            <div
                class="absolute inset-0 bg-motif opacity-[0.14]"
                aria-hidden="true"
            />
        </template>
    </div>
</template>
