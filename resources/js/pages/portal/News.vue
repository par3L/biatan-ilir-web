<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import Pagination from '@/components/sid/Pagination.vue';
import type { ContentSummary, Paginated } from '@/types/sid';

const props = defineProps<{
    news: Paginated<ContentSummary>;
    filter: { search: string };
}>();

const search = ref(props.filter.search);

function runSearch(): void {
    router.get('/news', search.value ? { search: search.value } : {}, {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head title="Berita & Pengumuman" />

    <PageHeading
        title="Berita & pengumuman kampung"
        description="Kabar terbaru dari Pemerintah Kampung Biatan Ilir."
        :breadcrumbs="[{ label: 'Berita' }]"
    >
        <form class="mt-6 flex max-w-md gap-2" @submit.prevent="runSearch">
            <div class="relative flex-1">
                <Search
                    :size="18"
                    :stroke-width="1.5"
                    class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-ink-400"
                    aria-hidden="true"
                />
                <label for="search-news" class="sr-only">Cari berita</label>
                <input
                    id="search-news"
                    v-model="search"
                    type="search"
                    placeholder="Cari berita…"
                    class="h-11 w-full rounded-md border border-line-300 bg-white pr-3 pl-10 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                />
            </div>
            <button
                type="submit"
                class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
            >
                Cari
            </button>
        </form>
    </PageHeading>

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div
            v-if="news.data.length"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <ContentCard
                v-for="item in news.data"
                :key="item.slug"
                :content="item"
                :href="`/news/${item.slug}`"
            />
        </div>

        <EmptyState
            v-else
            title="Tidak ada berita yang cocok"
            message="Coba kata kunci lain atau lihat seluruh berita."
            icon="file-text"
        />

        <div class="mt-10">
            <Pagination
                :links="news.links"
                :from="news.from"
                :to="news.to"
                :total="news.total"
            />
        </div>
    </div>
</template>
