<script setup lang="ts">
/**
 * a card for one news article, product or destination.
 *
 * one component for all three because the card shows the same things for each —
 * image, category, title, summary. the differences live on the detail pages.
 *
 * below `md` the card turns on its side: a square thumbnail on the left, text
 * on the right, the way every news app on a phone lays out a feed. the tall
 * tile is right in a three-column grid and wrong in a single column — the
 * landing page's produk and destinasi band alone ran to 3,288px, so a visitor
 * scrolled nearly four screens through seven cards. each `md:` utility restores
 * the tile exactly, so the desktop rendering is unchanged.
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
        class="group flex h-full gap-3.5 overflow-hidden rounded-card border border-line-200 bg-white p-3 transition-all duration-150 ease-civic hover:-translate-y-px hover:border-brand-500 hover:shadow-sm md:flex-col md:gap-0 md:p-0"
    >
        <!-- the wrapper carries the width so ContentImage keeps its own
             `w-full`; setting both on one element would leave the winner to
             stylesheet order rather than to intent. -->
        <div class="w-24 shrink-0 md:w-full">
            <ContentImage
                :src="content.image"
                :alt="content.title"
                ratio="aspect-square md:aspect-[16/10]"
            />
        </div>

        <div class="flex min-w-0 flex-1 flex-col md:p-5">
            <div class="flex items-center gap-2 text-label uppercase">
                <span v-if="content.category" class="truncate text-brand-600">{{
                    content.category
                }}</span>
                <span
                    v-if="content.category && content.date"
                    class="text-line-300"
                    >·</span
                >
                <span v-if="content.date" class="shrink-0 text-ink-400">{{
                    content.date
                }}</span>
            </div>

            <h3
                class="mt-1.5 line-clamp-2 text-h4 break-words text-ink-900 group-hover:text-brand-700 md:mt-2 md:line-clamp-none"
            >
                {{ content.title }}
            </h3>
            <p
                class="mt-1 line-clamp-2 text-body-sm break-words text-ink-500 md:mt-2 md:line-clamp-3"
            >
                {{ content.summary }}
            </p>
        </div>
    </Link>
</template>
