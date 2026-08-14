<script setup lang="ts">
/**
 * service card: icon in a teal-50 rounded square, title, one-line description,
 * arrow affordance. hover lifts by 1px and turns the border teal
 * (design system §4).
 *
 * below `md` the same card is laid out as a *list row* rather than a tile: the
 * icon sits beside the title instead of above it, and the description is
 * clamped to one line. the tile is a good shape in a three-column grid and a
 * poor one in a single column — six stacked tiles ran to roughly 1,400px on a
 * 390px phone, so a visitor scrolled past most of the catalogue to reach the
 * section below it. every `md:` utility here restores the tile exactly, so the
 * desktop rendering is byte-for-byte what it was.
 */
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import Icon from '@/components/sid/Icon.vue';

defineProps<{
    href: string;
    name: string;
    description: string;
    icon: string;
    estimatedDays?: number;
    fee?: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="group flex h-full flex-col rounded-card border border-line-200 bg-white p-4 transition-all duration-150 ease-civic hover:-translate-y-px hover:border-brand-500 hover:shadow-sm md:p-5"
    >
        <!-- icon and title share a row on a phone and stack from md up. -->
        <div class="flex items-center gap-3.5 md:block">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 md:size-11"
            >
                <Icon :name="icon" :size="22" />
            </span>

            <h3 class="min-w-0 text-h4 break-words text-ink-900 md:mt-4">
                {{ name }}
            </h3>
        </div>

        <p
            class="mt-2 line-clamp-1 text-body-sm text-ink-500 md:mt-1.5 md:line-clamp-2"
        >
            {{ description }}
        </p>

        <div
            class="mt-2.5 flex items-center justify-between gap-3 md:mt-4 md:border-t md:border-line-200 md:pt-3"
        >
            <span
                v-if="estimatedDays !== undefined"
                class="text-body-sm text-ink-500"
            >
                {{ estimatedDays }} hari kerja ·
                <span class="font-semibold text-brand-600">{{ fee }}</span>
            </span>
            <ArrowRight
                :size="18"
                :stroke-width="1.5"
                class="ml-auto shrink-0 text-brand-600 transition-transform duration-150 ease-civic group-hover:translate-x-1"
                aria-hidden="true"
            />
        </div>
    </Link>
</template>
