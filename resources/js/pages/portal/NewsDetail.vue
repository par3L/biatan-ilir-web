<script setup lang="ts">
/**
 * one news article, with related items beneath it.
 *
 * the body is rendered as text, never as html — an editor's copy is not a template,
 * and treating it as one would put a stored-xss hole in the most public page on
 * the site.
 */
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

/*
 * attribution for an article the kampung did not report itself.
 *
 * `meta` is free-form on purpose — a product records its producer, an article
 * records where the reporting came from — so the keys are read defensively
 * rather than typed into the Content shape.
 *
 * the source link is the part that matters: restating a newspaper's reporting
 * without naming it is passing off somebody else's work, and a reader who
 * wants to check the original should not have to search for it.
 */
const meta = computed<Record<string, string>>(
    () => (props.article.meta ?? {}) as Record<string, string>,
);

const sourceUrl = computed(() => {
    const url = meta.value.source_url;

    // only ever link out over https, and never let a `javascript:` url from
    // the database become an href.
    return typeof url === 'string' && url.startsWith('https://') ? url : null;
});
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
        <!-- light type: the banner now sits on a photograph. -->
        <p
            class="mt-4 flex flex-wrap items-center gap-2 text-body-sm text-paper/80"
        >
            <span
                v-if="article.category"
                class="rounded-full bg-paper/15 px-3 py-1 font-semibold text-paper"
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

        <p
            v-if="article.image && meta.photo_credit"
            class="mt-2 text-xs break-words text-ink-500"
        >
            {{ meta.photo_credit }}
        </p>

        <div class="prose-kampung mt-8">
            <p v-for="(p, index) in paragraphs" :key="index">{{ p }}</p>
        </div>

        <!-- where the reporting came from. `rel=noopener` because the link
             leaves the site, and `nofollow ugc` because the destination is
             data, not an endorsement the kampung is making. -->
        <footer
            v-if="meta.source"
            class="mt-8 rounded-card border border-line-200 bg-surface-50 p-4 text-body-sm text-ink-700"
        >
            <!-- built as one interpolation rather than a run of tags: the
                 template whitespace between them rendered as "Diskominfo
                 Berau , 10 November 2025". -->
            <p class="break-words">
                Sumber:
                <span class="font-semibold text-ink-900">{{
                    [meta.source, meta.reported_on].filter(Boolean).join(', ')
                }}</span>
            </p>
            <a
                v-if="sourceUrl"
                :href="sourceUrl"
                target="_blank"
                rel="noopener noreferrer nofollow ugc"
                class="mt-1 inline-block py-1 font-semibold break-all text-brand-700 hover:underline"
            >
                Baca berita aslinya
            </a>
        </footer>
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
