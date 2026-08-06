<script setup lang="ts">
/**
 * public page header with breadcrumbs over the motif backdrop.
 */
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';

defineProps<{
    title: string;
    description?: string;
    breadcrumbs?: { label: string; href?: string }[];
}>();
</script>

<template>
    <section
        class="relative isolate screen-section overflow-hidden border-b border-line-200 bg-surface-50"
    >
        <div
            class="absolute inset-0 bg-motif opacity-[0.06]"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 sm:py-12 md:py-16"
        >
            <nav v-if="breadcrumbs?.length" aria-label="Remah roti">
                <ol
                    class="flex flex-wrap items-center gap-1 text-body-sm text-ink-500"
                >
                    <li class="flex items-center gap-1">
                        <Link
                            href="/"
                            class="hover:text-brand-700 hover:underline"
                            >Beranda</Link
                        >
                        <ChevronRight
                            :size="14"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </li>
                    <li
                        v-for="(item, index) in breadcrumbs"
                        :key="item.label"
                        class="flex items-center gap-1"
                    >
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            class="hover:text-brand-700 hover:underline"
                        >
                            {{ item.label }}
                        </Link>
                        <span v-else class="font-medium text-ink-900">{{
                            item.label
                        }}</span>
                        <ChevronRight
                            v-if="index < breadcrumbs.length - 1"
                            :size="14"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </li>
                </ol>
            </nav>

            <!-- the h1 token is 36px, which is oversized next to a 360px phone
                 screen; step it down one notch below sm and let the token take
                 over from tablet up. -->
            <h1
                class="mt-4 max-w-3xl font-heading text-[1.75rem] leading-[1.2] font-bold tracking-[-0.02em] text-ink-900 sm:text-h1"
            >
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="mt-3 measure text-body text-ink-500 sm:mt-4 sm:text-body-lg"
            >
                {{ description }}
            </p>

            <slot />
        </div>
    </section>
</template>
