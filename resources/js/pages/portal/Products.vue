<script setup lang="ts">
/**
 * the public catalogue of produk unggulan.
 *
 * category is a server-side filter for the same reason search is on the news page:
 * only one page of items is in hand at a time.
 */
import { Head, Link, router } from '@inertiajs/vue3';
import ContentCard from '@/components/sid/ContentCard.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import Pagination from '@/components/sid/Pagination.vue';
import type { ContentSummary, Paginated } from '@/types/sid';

defineProps<{
    products: Paginated<ContentSummary>;
    categories: string[];
    filter: { category: string };
}>();

function pickCategory(value: string): void {
    router.get('/products', value ? { category: value } : {}, {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head title="Produk & Keunikan Kampung" />

    <PageHeading
        title="Produk & keunikan kampung"
        description="Hasil bumi, olahan pangan, dan kerajinan warga Biatan Ilir yang dapat dipesan langsung ke pelaku usaha."
        :breadcrumbs="[{ label: 'Produk & keunikan' }]"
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
            v-if="products.data.length"
            v-reveal.stagger
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <ContentCard
                v-for="item in products.data"
                :key="item.slug"
                :content="item"
                :href="`/products/${item.slug}`"
            />
        </div>

        <EmptyState
            v-else
            title="Belum ada produk pada kategori ini"
            message="Coba pilih kategori lain atau kembali lagi nanti."
            icon="store"
        >
            <Link
                href="/products"
                class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
            >
                Lihat semua produk
            </Link>
        </EmptyState>

        <div class="mt-10">
            <Pagination
                :links="products.links"
                :from="products.from"
                :to="products.to"
                :total="products.total"
            />
        </div>
    </div>
</template>
