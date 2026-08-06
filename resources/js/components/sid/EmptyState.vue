<script setup lang="ts">
/**
 * empty state over the village motif backdrop (design system §5).
 */
import Icon from '@/components/sid/Icon.vue';

withDefaults(
    defineProps<{
        title: string;
        message?: string;
        icon?: string;
    }>(),
    { message: undefined, icon: 'inbox' },
);
</script>

<template>
    <div
        class="relative overflow-hidden rounded-card border border-dashed border-line-300 bg-surface-50 px-6 py-14 text-center"
    >
        <div
            class="absolute inset-0 bg-motif opacity-[0.05]"
            aria-hidden="true"
        />

        <div class="relative">
            <span
                class="mx-auto flex size-12 items-center justify-center rounded-full bg-white text-brand-600 ring-1 ring-line-200"
            >
                <Icon :name="icon" :size="22" />
            </span>

            <p class="mt-4 text-h4 text-ink-900">{{ title }}</p>
            <p
                v-if="message"
                class="mx-auto mt-2 measure text-body-sm text-ink-500"
            >
                {{ message }}
            </p>

            <div class="mt-5">
                <slot />
            </div>
        </div>
    </div>
</template>
