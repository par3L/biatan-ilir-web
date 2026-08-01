<script setup lang="ts">
/**
 * The site's brand mark (header / footer).
 *
 * Shows the official Kabupaten Berau emblem once the operator drops the file at
 * `public/images/logo-berau.png` (or `.svg` — adjust the `src` below). Until
 * then it falls back to the "BI" monogram, so the layout never renders a broken
 * image. Swapping in the real emblem is a drop-in file, no code change.
 *
 * The emblem is an official government symbol and is intentionally NOT bundled
 * in the repository — the office supplies its own authoritative copy.
 */
import { ref } from 'vue';

withDefaults(defineProps<{ size?: number }>(), { size: 44 });

/** Flips to the monogram fallback if the emblem file is absent. */
const failed = ref(false);
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden rounded-lg"
        :class="
            failed
                ? 'bg-brand-900 font-heading font-extrabold text-paper'
                : 'bg-white ring-1 ring-line-200'
        "
        :style="{
            width: `${size}px`,
            height: `${size}px`,
            fontSize: `${Math.round(size * 0.4)}px`,
        }"
        aria-hidden="true"
    >
        <img
            v-if="!failed"
            src="/images/logo-berau.png"
            alt=""
            class="size-full object-contain p-0.5"
            @error="failed = true"
        />
        <template v-else>BI</template>
    </span>
</template>
