<script setup lang="ts">
/**
 * one produk unggulan.
 *
 * the "fakta" list is whatever key/value pairs the editor entered (pelaku usaha,
 * harga, kontak). it is deliberately free-form: a village catalogue collects
 * different facts for honey than it does for woven rattan.
 */
import { Head, Link } from '@inertiajs/vue3';
import { Phone, Store, Tag } from '@lucide/vue';
import { computed } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import ContentImage from '@/components/sid/ContentImage.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import type { Content, ContentSummary } from '@/types/sid';

const props = defineProps<{
    product: Content;
    others: ContentSummary[];
}>();

const meta = computed(
    () => (props.product.meta ?? {}) as Record<string, string>,
);
const paragraphs = computed(() =>
    props.product.body.split('\n\n').filter(Boolean),
);
</script>

<template>
    <Head :title="product.title">
        <meta name="description" :content="product.summary" />
    </Head>

    <PageHeading
        :title="product.title"
        :breadcrumbs="[
            { label: 'Produk', href: '/products' },
            { label: product.category ?? 'Detail' },
        ]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-14">
            <article>
                <ContentImage
                    :src="product.image"
                    :alt="product.title"
                    ratio="aspect-[16/10]"
                />

                <div class="prose-kampung mt-8">
                    <p v-for="(p, index) in paragraphs" :key="index">{{ p }}</p>
                </div>
            </article>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Informasi produk</h2>

                    <dl class="mt-4 space-y-4 text-body-sm">
                        <div v-if="meta.producer" class="flex gap-3">
                            <Store
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Pelaku usaha
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.producer }}
                                </dd>
                            </div>
                        </div>
                        <div v-if="meta.price" class="flex gap-3">
                            <Tag
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Kisaran harga
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.price }}
                                </dd>
                            </div>
                        </div>
                        <div v-if="meta.contact" class="flex gap-3">
                            <Phone
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Kontak pemesanan
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.contact }}
                                </dd>
                            </div>
                        </div>
                        <div
                            v-if="meta.availability"
                            class="border-t border-line-200 pt-4"
                        >
                            <dt class="text-label text-ink-500 uppercase">
                                Ketersediaan
                            </dt>
                            <dd class="mt-0.5 text-ink-700">
                                {{ meta.availability }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>

        <section
            v-if="others.length"
            class="mt-16 border-t border-line-200 pt-12"
        >
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-h3 text-ink-900">Produk lainnya</h2>
                <Link
                    href="/products"
                    class="text-body-sm font-semibold text-brand-600 hover:underline"
                    >Semua produk</Link
                >
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ContentCard
                    v-for="item in others"
                    :key="item.slug"
                    :content="item"
                    :href="`/products/${item.slug}`"
                />
            </div>
        </section>
    </div>
</template>
