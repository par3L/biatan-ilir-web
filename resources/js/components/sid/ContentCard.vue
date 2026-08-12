<script setup lang="ts">
/**
 * a card for one news article, product or destination.
 *
 * one component for all three because the card shows the same things for each —
 * image, category, title, summary. the differences live on the detail pages.
 */
import { Link } from '@inertiajs/vue3';
import ContentImage from '@/components/sid/ContentImage.vue';
import type { ContentSummary } from '@/types/sid';

defineProps<{
    content: ContentSummary;
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="group flex h-full flex-col overflow-hidden rounded-card border border-line-200 bg-white transition-all duration-150 ease-civic hover:-translate-y-px hover:border-brand-500 hover:shadow-sm"
    >
        <ContentImage :src="content.image" :alt="content.title" />

        <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center gap-2 text-label uppercase">
                <span v-if="content.category" class="text-brand-600">{{
                    content.category
                }}</span>
                <span
                    v-if="content.category && content.date"
                    class="text-line-300"
                    >·</span
                >
                <span v-if="content.date" class="text-ink-400">{{
                    content.date
                }}</span>
            </div>

            <h3 class="mt-2 text-h4 text-ink-900 group-hover:text-brand-700">
                {{ content.title }}
            </h3>
            <p class="mt-2 line-clamp-3 text-body-sm text-ink-500">
                {{ content.summary }}
            </p>
        </div>
    </Link>
</template>
