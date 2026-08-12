<script setup lang="ts">
/**
 * one destination.
 *
 * carries the facilities and opening hours an editor recorded, plus the map link
 * when coordinates were entered.
 */
import { Head, Link } from '@inertiajs/vue3';
import { Check, Clock, Phone, Ticket, Users } from '@lucide/vue';
import { computed } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import ContentImage from '@/components/sid/ContentImage.vue';
import LocationMap from '@/components/sid/LocationMap.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import type { Content, ContentSummary } from '@/types/sid';

const props = defineProps<{
    destination: Content;
    others: ContentSummary[];
}>();

const meta = computed(
    () => (props.destination.meta ?? {}) as Record<string, unknown>,
);
const paragraphs = computed(() =>
    props.destination.body.split('\n\n').filter(Boolean),
);
const facilities = computed(() =>
    Array.isArray(meta.value.facilities)
        ? (meta.value.facilities as string[])
        : [],
);
const coordinates = computed(
    () => meta.value.coordinates as { lat: number; lng: number } | undefined,
);
</script>

<template>
    <Head :title="destination.title">
        <meta name="description" :content="destination.summary" />
    </Head>

    <PageHeading
        :title="destination.title"
        :breadcrumbs="[
            { label: 'Wisata', href: '/tourism' },
            { label: destination.category ?? 'Detail' },
        ]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-14">
            <article>
                <ContentImage
                    :src="destination.image"
                    :alt="destination.title"
                    ratio="aspect-[16/9]"
                />

                <div class="prose-kampung mt-8">
                    <p v-for="(p, index) in paragraphs" :key="index">{{ p }}</p>
                </div>

                <div v-if="facilities.length" class="mt-8">
                    <h2 class="text-h4 text-ink-900">Fasilitas</h2>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        <li
                            v-for="item in facilities"
                            :key="item"
                            class="inline-flex items-center gap-1.5 rounded-full bg-surface-50 px-3 py-1.5 text-body-sm text-ink-700"
                        >
                            <Check
                                :size="14"
                                :stroke-width="2"
                                class="text-state-valid-fg"
                                aria-hidden="true"
                            />
                            {{ item }}
                        </li>
                    </ul>
                </div>

                <div
                    v-if="typeof meta.route === 'string'"
                    class="mt-8 rounded-card border border-line-200 bg-surface-50 p-5"
                >
                    <h2 class="text-h4 text-ink-900">Rute & akses</h2>
                    <p class="mt-2 text-body text-ink-700">{{ meta.route }}</p>
                </div>

                <div v-if="coordinates" class="mt-8">
                    <LocationMap
                        :lat="coordinates.lat"
                        :lng="coordinates.lng"
                        :label="destination.title"
                        :zoom="14"
                    />
                </div>
            </article>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Informasi kunjungan</h2>

                    <dl class="mt-4 space-y-4 text-body-sm">
                        <div v-if="meta.operating_hours" class="flex gap-3">
                            <Clock
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Jam operasional
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.operating_hours }}
                                </dd>
                            </div>
                        </div>
                        <div v-if="meta.ticket" class="flex gap-3">
                            <Ticket
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Tiket masuk
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.ticket }}
                                </dd>
                            </div>
                        </div>
                        <div v-if="meta.manager" class="flex gap-3">
                            <Users
                                :size="18"
                                :stroke-width="1.5"
                                class="mt-0.5 shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Pengelola
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.manager }}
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
                                    Kontak
                                </dt>
                                <dd class="mt-0.5 text-ink-900">
                                    {{ meta.contact }}
                                </dd>
                            </div>
                        </div>
                        <div
                            v-if="meta.location"
                            class="border-t border-line-200 pt-4"
                        >
                            <dt class="text-label text-ink-500 uppercase">
                                Lokasi
                            </dt>
                            <dd class="mt-0.5 text-ink-700">
                                {{ meta.location }}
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
                <h2 class="text-h3 text-ink-900">Destinasi lainnya</h2>
                <Link
                    href="/tourism"
                    class="text-body-sm font-semibold text-brand-600 hover:underline"
                    >Semua destinasi</Link
                >
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ContentCard
                    v-for="item in others"
                    :key="item.slug"
                    :content="item"
                    :href="`/tourism/${item.slug}`"
                />
            </div>
        </section>
    </div>
</template>
