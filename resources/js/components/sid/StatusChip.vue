<script setup lang="ts">
/**
 * Status chip: background, icon and text together.
 *
 * The icon is not decoration — status must never be conveyed by colour alone
 * (design system §4, WCAG 1.4.1).
 */
import { computed } from 'vue';
import Icon from '@/components/sid/Icon.vue';
import type { Tone } from '@/types/sid';

const props = withDefaults(
    defineProps<{
        label: string;
        tone: Tone;
        icon?: string;
        size?: 'sm' | 'md';
    }>(),
    { icon: undefined, size: 'md' },
);

const STYLES: Record<Tone, string> = {
    draft: 'bg-state-draft-bg text-state-draft-fg',
    sent: 'bg-state-sent-bg text-state-sent-fg',
    review: 'bg-state-review-bg text-state-review-fg',
    valid: 'bg-state-valid-bg text-state-valid-fg',
    reject: 'bg-state-reject-bg text-state-reject-fg',
};

const classes = computed(() => STYLES[props.tone] ?? STYLES.draft);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full font-semibold whitespace-nowrap"
        :class="[
            classes,
            size === 'sm' ? 'px-2.5 py-0.5 text-xs' : 'px-3 py-1 text-body-sm',
        ]"
    >
        <Icon v-if="icon" :name="icon" :size="size === 'sm' ? 13 : 15" />
        {{ label }}
    </span>
</template>
