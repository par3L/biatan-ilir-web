<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import ContentImage from '@/components/sid/ContentImage.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import { formatDate } from '@/lib/format';
import type { Content, ContentSummary } from '@/types/sid';

const props = defineProps<{
    article: Content;
    others: ContentSummary[];
}>();

const paragraphs = computed(() =>
    props.article.body.split('\n\n').filter(Boolean),
);
</script>

<template>
    <Head :title="article.title">
        <meta name="description" :content="article.summary" />
    </Head>

    <PageHeading
        :title="article.title"
        :breadcrumbs="[
            { label: 'Berita', href: '/news' },
            { label: article.category ?? 'Detail' },
        ]"
    >
        <p
            class="mt-4 flex flex-wrap items-center gap-2 text-body-sm text-ink-500"
        >
            <span
                v-if="article.category"
                class="rounded-full bg-brand-50 px-3 py-1 font-semibold text-brand-700"
            >
                {{ article.category }}
            </span>
            <span v-if="article.published_at"
                >Dipublikasikan {{ formatDate(article.published_at) }}</span
            >
        </p>
    </PageHeading>

    <article
        class="mx-auto screen-section max-w-[760px] px-4 py-12 sm:px-6 md:py-16"
    >
        <ContentImage
            :src="article.image"
            :alt="article.title"
            ratio="aspect-[16/9]"
        />

        <div class="prose-kampung mt-8">
            <p v-for="(p, index) in paragraphs" :key="index">{{ p }}</p>
        </div>
    </article>

    <section
        v-if="others.length"
        class="screen-section border-t border-line-200 bg-surface-50"
    >
        <div class="mx-auto w-full max-w-[1200px] px-4 py-14 sm:px-6">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-h3 text-ink-900">Berita lainnya</h2>
                <Link
                    href="/news"
                    class="text-body-sm font-semibold text-brand-600 hover:underline"
                >
                    Arsip berita
                </Link>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ContentCard
                    v-for="item in others"
                    :key="item.slug"
                    :content="item"
                    :href="`/news/${item.slug}`"
                />
            </div>
        </div>
    </section>
</template>
