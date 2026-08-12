<script setup lang="ts">
/**
 * the site's brand mark: the official kabupaten berau emblem, shown in the
 * portal header, the dashboard header and anywhere the village identity appears.
 *
 * if the file is ever missing the component falls back to a "bi" monogram
 * rather than rendering a broken image, so the header never collapses.
 */
import { ref } from 'vue';

withDefaults(defineProps<{ size?: number }>(), { size: 44 });

/** flips to the monogram fallback if the emblem file cannot be loaded. */
const failed = ref(false);
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden"
        :class="
            failed
                ? 'rounded-lg bg-brand-900 font-heading font-extrabold text-paper'
                : ''
        "
        :style="{
            width: `${size}px`,
            height: `${size}px`,
            fontSize: `${Math.round(size * 0.4)}px`,
        }"
        aria-hidden="true"
    >
        <!-- a right-sized webp raster of the emblem (~60KB): the source svg was
             a 4.5MB traced vector, far too heavy to load in the header of every
             page for something drawn at 44px. -->
        <img
            v-if="!failed"
            src="/logo_berau.webp"
            alt=""
            width="430"
            height="512"
            class="size-full object-contain"
            @error="failed = true"
        />
        <template v-else>BI</template>
    </span>
</template>
