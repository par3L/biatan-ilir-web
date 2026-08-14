<script setup lang="ts">
/**
 * heading for a band of the landing page.
 *
 * kept separate from PageHeading: this one sits inside a page next to content,
 * while PageHeading is the banner that opens one.
 */
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';

defineProps<{
    eyebrow?: string;
    title: string;
    description?: string;
    link?: string;
    linkLabel?: string;
}>();
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <p v-if="eyebrow" class="text-label text-brand-600 uppercase">
                {{ eyebrow }}
            </p>
            <h2 class="mt-2 text-h2 text-ink-900">{{ title }}</h2>
            <p v-if="description" class="mt-2 text-body text-ink-500 sm:mt-3">
                {{ description }}
            </p>
        </div>

        <Link
            v-if="link"
            :href="link"
            class="inline-flex min-h-6 items-center gap-1.5 py-1 text-body-sm font-semibold text-brand-600 underline-offset-4 hover:underline"
        >
            {{ linkLabel ?? 'Lihat semua' }}
            <ArrowRight :size="16" :stroke-width="1.5" aria-hidden="true" />
        </Link>
    </div>
</template>
