<script setup lang="ts">
/**
 * statistic card: label, value, delta, and — crucially — the source and the
 * date it was last updated.
 *
 * that last line is the single highest-value trust element on the site; the
 * component requires it rather than treating it as optional (design system §4,
 * srs br-02).
 */
import type { Statistic } from '@/types/sid';

defineProps<{ stat: Statistic }>();
</script>

<template>
    <!-- the tighter padding and smaller figure below `sm` are what let two of
         these sit side by side on a phone without the value wrapping. every
         `sm:` value is the original, so tablet and desktop are unchanged. -->
    <article
        class="flex h-full flex-col rounded-card border border-line-200 bg-white p-4 sm:p-6"
    >
        <p class="text-label break-words text-ink-500 uppercase">
            {{ stat.label }}
        </p>

        <p class="mt-2.5 flex flex-wrap items-baseline gap-x-1.5 sm:mt-3">
            <span
                class="font-heading text-[1.625rem] leading-none font-bold break-words text-brand-900 tabular sm:text-[2.5rem]"
            >
                {{ stat.value }}
            </span>
            <span v-if="stat.unit" class="text-body-sm text-ink-500">{{
                stat.unit
            }}</span>
        </p>

        <p
            v-if="stat.delta"
            class="mt-2 text-body-sm font-medium text-brand-600"
        >
            {{ stat.delta }}
        </p>

        <p class="mt-auto pt-4 text-xs leading-relaxed text-ink-400">
            Sumber: {{ stat.source }}<br />
            Diperbarui {{ stat.updated }}
        </p>
    </article>
</template>
