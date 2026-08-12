<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import SectionHeading from '@/components/sid/SectionHeading.vue';
import StatCard from '@/components/sid/StatCard.vue';
import type { Statistic } from '@/types/sid';

defineProps<{
    profile: {
        history?: string;
        vision?: string;
        mission?: string[];
        demographics?: string;
    };
    location: {
        boundaries?: { direction: string; borders: string }[];
        rt_count?: number;
        rt_note?: string;
    };
    statistics: Statistic[];
}>();
</script>

<template>
    <Head title="Profil Kampung" />

    <PageHeading
        title="Profil Kampung Biatan Ilir"
        description="Sejarah, visi dan misi, serta gambaran kondisi masyarakat Kampung Biatan Ilir."
        :breadcrumbs="[{ label: 'Profil Kampung' }]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_320px] lg:gap-16">
            <article>
                <h2 class="text-h2 text-ink-900">Sejarah singkat</h2>
                <div class="prose-kampung mt-5">
                    <p
                        v-for="(paragraph, index) in (
                            profile.history ?? ''
                        ).split('\n\n')"
                        :key="index"
                    >
                        {{ paragraph }}
                    </p>
                </div>

                <h2 class="mt-14 text-h2 text-ink-900">Visi</h2>
                <blockquote
                    class="mt-5 rounded-card border-l-2 border-brand-500 bg-surface-50 px-6 py-5"
                >
                    <p class="text-body-lg text-ink-900">
                        {{ profile.vision }}
                    </p>
                </blockquote>

                <h2 class="mt-14 text-h2 text-ink-900">Misi</h2>
                <ul class="mt-5 space-y-3">
                    <li
                        v-for="(mission, index) in profile.mission ?? []"
                        :key="index"
                        class="flex gap-3 text-body-lg text-ink-700"
                    >
                        <span
                            class="mt-1 flex size-6 shrink-0 items-center justify-center rounded-full bg-state-valid-bg text-state-valid-fg"
                        >
                            <Check
                                :size="14"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                        </span>
                        {{ mission }}
                    </li>
                </ul>

                <h2 class="mt-14 text-h2 text-ink-900">Kondisi demografi</h2>
                <div class="prose-kampung mt-5">
                    <p
                        v-for="(paragraph, index) in (
                            profile.demographics ?? ''
                        ).split('\n\n')"
                        :key="index"
                    >
                        {{ paragraph }}
                    </p>
                </div>
            </article>

            <aside class="space-y-6">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Batas wilayah</h2>
                    <dl class="mt-4 space-y-3 text-body-sm">
                        <div
                            v-for="boundary in location.boundaries ?? []"
                            :key="boundary.direction"
                            class="flex justify-between gap-4 border-b border-line-200 pb-3 last:border-0 last:pb-0"
                        >
                            <dt class="font-medium text-ink-900">
                                Sebelah {{ boundary.direction }}
                            </dt>
                            <dd class="text-right text-ink-500">
                                {{ boundary.borders }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Pembagian wilayah</h2>
                    <!-- rukun tetangga only; the village has no dusun. -->
                    <ul class="mt-4 space-y-2 text-body-sm text-ink-700">
                        <li
                            v-for="n in location.rt_count ?? 5"
                            :key="n"
                            class="flex items-center gap-2 rounded-md bg-surface-50 px-3 py-2 tabular"
                        >
                            RT {{ String(n).padStart(3, '0') }}
                        </li>
                    </ul>
                    <p
                        v-if="location.rt_note"
                        class="mt-3 text-body-sm text-ink-500"
                    >
                        {{ location.rt_note }}
                    </p>
                </div>
            </aside>
        </div>

        <section class="mt-20">
            <SectionHeading
                eyebrow="Data kampung"
                title="Statistik Kampung Biatan Ilir"
                description="Angka berikut disajikan lengkap dengan sumber dan tanggal pembaruan."
            />

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    v-for="stat in statistics"
                    :key="stat.label"
                    :stat="stat"
                />
            </div>
        </section>
    </div>
</template>
