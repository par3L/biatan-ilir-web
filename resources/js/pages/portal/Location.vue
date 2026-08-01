<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Compass, Mountain, Route } from '@lucide/vue';
import LocationMap from '@/components/sid/LocationMap.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import StatCard from '@/components/sid/StatCard.vue';
import type { Statistic } from '@/types/sid';

defineProps<{
    location: {
        coordinates?: { lat: number; lng: number };
        zoom?: number;
        boundaries?: { direction: string; borders: string }[];
        topography?: string;
        accessibility?: string;
        distances?: { destination: string; value: string; travel: string }[];
        hamlets?: string[];
        note?: string;
    };
    statistics: Statistic[];
}>();
</script>

<template>
    <Head title="Letak & Wilayah" />

    <PageHeading
        title="Letak & wilayah desa"
        description="Posisi geografis, batas administratif, kondisi topografi, dan akses menuju Desa Biatan Ilir."
        :breadcrumbs="[
            { label: 'Profil Desa', href: '/profile' },
            { label: 'Letak & wilayah' },
        ]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-16 sm:px-6 md:py-20"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-14">
            <div>
                <LocationMap
                    v-if="location.coordinates"
                    :lat="location.coordinates.lat"
                    :lng="location.coordinates.lng"
                    :zoom="location.zoom ?? 13"
                    label="Kantor Desa Biatan Ilir"
                />

                <p v-if="location.note" class="mt-3 text-body-sm text-ink-400">
                    {{ location.note }}
                </p>

                <div class="mt-12 space-y-10">
                    <section>
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                            >
                                <Mountain
                                    :size="20"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                            </span>
                            <h2 class="text-h3 text-ink-900">Topografi</h2>
                        </div>
                        <p class="mt-4 text-body-lg text-ink-700">
                            {{ location.topography }}
                        </p>
                    </section>

                    <section>
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                            >
                                <Route
                                    :size="20"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                            </span>
                            <h2 class="text-h3 text-ink-900">Aksesibilitas</h2>
                        </div>
                        <p class="mt-4 text-body-lg text-ink-700">
                            {{ location.accessibility }}
                        </p>
                    </section>

                    <section>
                        <h2 class="text-h3 text-ink-900">
                            Jarak ke pusat pemerintahan
                        </h2>

                        <div class="mt-5 overflow-x-auto">
                            <table
                                class="w-full min-w-[480px] border-collapse text-body-sm"
                            >
                                <caption class="sr-only">
                                    Jarak dan waktu tempuh dari Desa Biatan Ilir
                                </caption>
                                <thead>
                                    <tr class="bg-surface-50 text-left">
                                        <th
                                            scope="col"
                                            class="rounded-l-md px-4 py-3 font-semibold text-ink-900"
                                        >
                                            Tujuan
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-4 py-3 text-right font-semibold text-ink-900"
                                        >
                                            Jarak
                                        </th>
                                        <th
                                            scope="col"
                                            class="rounded-r-md px-4 py-3 text-right font-semibold text-ink-900"
                                        >
                                            Waktu tempuh
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="row in location.distances ?? []"
                                        :key="row.destination"
                                        class="border-b border-line-200"
                                    >
                                        <td class="px-4 py-3.5 text-ink-700">
                                            {{ row.destination }}
                                        </td>
                                        <td
                                            class="px-4 py-3.5 text-right text-ink-900 tabular"
                                        >
                                            {{ row.value }}
                                        </td>
                                        <td
                                            class="px-4 py-3.5 text-right text-ink-500 tabular"
                                        >
                                            {{ row.travel }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>

            <aside class="space-y-6">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Compass
                                :size="20"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </span>
                        <h2 class="text-h4 text-ink-900">Batas wilayah</h2>
                    </div>

                    <dl class="mt-4 space-y-3 text-body-sm">
                        <div
                            v-for="boundary in location.boundaries ?? []"
                            :key="boundary.direction"
                            class="border-b border-line-200 pb-3 last:border-0 last:pb-0"
                        >
                            <dt class="text-label text-ink-500 uppercase">
                                Sebelah {{ boundary.direction }}
                            </dt>
                            <dd class="mt-0.5 text-ink-900">
                                {{ boundary.borders }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Dusun</h2>
                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="hamlet in location.hamlets ?? []"
                            :key="hamlet"
                            class="rounded-md bg-surface-50 px-3 py-2 text-body-sm text-ink-700"
                        >
                            {{ hamlet }}
                        </li>
                    </ul>
                </div>

                <div v-if="statistics.length" class="space-y-4">
                    <StatCard
                        v-for="stat in statistics"
                        :key="stat.label"
                        :stat="stat"
                    />
                </div>
            </aside>
        </div>
    </div>
</template>
