<script setup lang="ts">
/**
 * Request timeline: one entry per step with its timestamp, the role that acted
 * and the note left behind (design system §4, SRS F-04.7).
 *
 * The acting officer is named by role, never personally.
 */
import Icon from '@/components/sid/Icon.vue';
import type { HistoryStep, Tone } from '@/types/sid';

defineProps<{ history: HistoryStep[] }>();

const DOT: Record<Tone, string> = {
    draft: 'bg-state-draft-bg text-state-draft-fg',
    sent: 'bg-state-sent-bg text-state-sent-fg',
    review: 'bg-state-review-bg text-state-review-fg',
    valid: 'bg-state-valid-bg text-state-valid-fg',
    reject: 'bg-state-reject-bg text-state-reject-fg',
};
</script>

<template>
    <ol class="relative space-y-6">
        <li
            v-for="(step, index) in history"
            :key="`${step.label}-${index}`"
            class="relative flex gap-4 pl-0"
        >
            <!-- Connector between steps -->
            <span
                v-if="index < history.length - 1"
                class="absolute top-9 left-[17px] h-[calc(100%+0.5rem)] w-px bg-line-200"
                aria-hidden="true"
            />

            <span
                class="relative z-10 flex size-9 shrink-0 items-center justify-center rounded-full"
                :class="DOT[step.tone]"
            >
                <Icon :name="step.icon" :size="17" />
            </span>

            <div class="flex-1 pb-1">
                <div
                    class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1"
                >
                    <p class="text-body font-semibold text-ink-900">
                        {{ step.label }}
                    </p>
                    <time class="text-body-sm text-ink-400 tabular">{{
                        step.time
                    }}</time>
                </div>

                <p class="mt-0.5 text-body-sm text-ink-500">{{ step.actor }}</p>

                <p
                    v-if="step.note"
                    class="mt-2 rounded-md border border-line-200 bg-surface-50 px-3 py-2 text-body-sm text-ink-700"
                >
                    {{ step.note }}
                </p>
            </div>
        </li>
    </ol>
</template>
