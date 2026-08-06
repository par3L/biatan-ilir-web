<script setup lang="ts">
/**
 * service card: icon in a teal-50 rounded square, title, one-line description,
 * arrow affordance. hover lifts by 1px and turns the border teal
 * (design system §4).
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
        class="group flex h-full flex-col rounded-card border border-line-200 bg-white p-5 transition-all duration-150 ease-civic hover:-translate-y-px hover:border-brand-500 hover:shadow-sm"
    >
        <span
            class="flex size-11 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
        >
            <Icon :name="icon" :size="22" />
        </span>

        <h3 class="mt-4 text-h4 text-ink-900">{{ name }}</h3>
        <p class="mt-1.5 line-clamp-2 text-body-sm text-ink-500">
            {{ description }}
        </p>

        <div
            class="mt-4 flex items-center justify-between gap-3 border-t border-line-200 pt-3"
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
