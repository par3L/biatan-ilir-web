<script setup lang="ts">
/**
 * Compact metric tile for dashboards.
 */
import Icon from '@/components/sid/Icon.vue';

defineProps<{
    label: string;
    value: number | string;
    icon: string;
}>();
</script>

<template>
    <article
        class="flex items-center gap-4 rounded-card border border-line-200 bg-white p-5"
    >
        <span
            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
        >
            <Icon :name="icon" :size="22" />
        </span>
        <div class="min-w-0">
            <p class="text-label text-ink-500 uppercase">{{ label }}</p>
            <p
                class="mt-0.5 font-heading text-h3 font-bold text-ink-900 tabular"
            >
                {{ value }}
            </p>
        </div>
    </article>
</template>
