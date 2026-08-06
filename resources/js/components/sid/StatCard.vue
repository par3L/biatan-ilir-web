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
    <article
        class="flex h-full flex-col rounded-card border border-line-200 bg-white p-5 sm:p-6"
    >
        <p class="text-label text-ink-500 uppercase">{{ stat.label }}</p>

        <p class="mt-3 flex items-baseline gap-1.5">
            <span
                class="font-heading text-[2rem] leading-none font-bold text-brand-900 tabular sm:text-[2.5rem]"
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
