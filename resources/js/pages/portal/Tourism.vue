<script setup lang="ts">
/**
 * the public list of destinations.
 *
 * same shape as the product catalogue — the two differ only in the facts their
 * detail pages carry.
 */
import { Head, Link, router } from '@inertiajs/vue3';
import ContentCard from '@/components/sid/ContentCard.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import Pagination from '@/components/sid/Pagination.vue';
import type { ContentSummary, Paginated } from '@/types/sid';

defineProps<{
    tourism: Paginated<ContentSummary>;
    categories: string[];
    filter: { category: string };
}>();

function pickCategory(value: string): void {
    router.get('/tourism', value ? { category: value } : {}, {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head title="Destinasi Wisata" />

    <PageHeading
        title="Destinasi wisata"
        description="Tempat yang dapat Anda kunjungi di Biatan Ilir, lengkap dengan rute, fasilitas, dan kontak pengelola."
        :breadcrumbs="[{ label: 'Destinasi wisata' }]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div v-if="categories.length" class="mb-8 flex flex-wrap gap-2">
            <button
                type="button"
                class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                :class="
                    filter.category === ''
                        ? 'border-brand-600 bg-brand-600 text-paper'
                        : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                "
                @click="pickCategory('')"
            >
                Semua
            </button>
            <button
                v-for="category in categories"
                :key="category"
                type="button"
                class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                :class="
                    filter.category === category
                        ? 'border-brand-600 bg-brand-600 text-paper'
                        : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                "
                @click="pickCategory(category)"
            >
                {{ category }}
            </button>
        </div>

        <div
            v-if="tourism.data.length"
            v-reveal.stagger
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <ContentCard
                v-for="item in tourism.data"
                :key="item.slug"
                :content="item"
                :href="`/tourism/${item.slug}`"
            />
        </div>

        <EmptyState
            v-else
            title="Belum ada destinasi pada kategori ini"
            message="Coba pilih kategori lain atau kembali lagi nanti."
            icon="building-2"
        >
            <Link
                href="/tourism"
                class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
            >
                Lihat semua destinasi
            </Link>
        </EmptyState>

        <div class="mt-10">
            <Pagination
                :links="tourism.links"
                :from="tourism.from"
                :to="tourism.to"
                :total="tourism.total"
            />
        </div>
    </div>
</template>
