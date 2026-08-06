<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
}>();
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap items-center justify-between gap-4 border-t border-line-200 pt-4"
        aria-label="Navigasi halaman"
    >
        <p class="text-body-sm text-ink-500">
            Menampilkan
            <span class="font-medium text-ink-900 tabular"
                >{{ from ?? 0 }}–{{ to ?? 0 }}</span
            >
            dari
            <span class="font-medium text-ink-900 tabular">{{ total }}</span>
            data
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li v-for="link in links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex h-11 min-w-11 items-center justify-center rounded-md border px-3 text-body-sm font-medium transition-colors duration-150 sm:h-9 sm:min-w-9"
                    :class="
                        link.active
                            ? 'border-brand-600 bg-brand-600 text-paper'
                            : 'border-line-200 bg-white text-ink-700 hover:border-brand-500 hover:text-brand-700'
                    "
                    :aria-current="link.active ? 'page' : undefined"
                >
                    <!-- Laravel provides the label as HTML entities (« »). -->
                    <span v-html="link.label" />
                </Link>
                <span
                    v-else
                    class="inline-flex h-11 min-w-11 items-center justify-center rounded-md border border-line-200 px-3 text-body-sm text-ink-400 sm:h-9 sm:min-w-9"
                    v-html="link.label"
                />
            </li>
        </ul>
    </nav>
</template>
