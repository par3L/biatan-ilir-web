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
        map_query?: string;
        boundaries?: { direction: string; borders: string }[];
        topography?: string;
        accessibility?: string;
        distances?: { destination: string; value: string; travel: string }[];
        rt_count?: number;
        rt_note?: string;
        note?: string;
    };
    statistics: Statistic[];
}>();
</script>

<template>
    <Head title="Letak & Wilayah" />

    <PageHeading
        title="Letak & wilayah kampung"
        description="Posisi geografis, batas administratif, kondisi topografi, dan akses menuju Kampung Biatan Ilir."
        :breadcrumbs="[
            { label: 'Profil Kampung', href: '/profile' },
            { label: 'Letak & wilayah' },
        ]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-14">
            <!-- min-w-0: a grid item defaults to min-width:auto, so without this
                 any wide child sets the column's floor and the page scrolls
                 sideways instead of the child clipping or scrolling itself. -->
            <div class="min-w-0">
                <LocationMap
                    v-if="location.coordinates"
                    :lat="location.coordinates.lat"
                    :lng="location.coordinates.lng"
                    :zoom="location.zoom ?? 13"
                    :query="location.map_query"
                    label="Kantor Kampung Biatan Ilir"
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

                        <!-- phones get a stacked card per destination. the
                             table needs ~480px of width for three columns to
                             stay legible, which is wider than a phone screen and
                             pushed the whole page sideways. same pattern the
                             staff tables use. -->
                        <ul class="mt-5 space-y-3 md:hidden">
                            <li
                                v-for="row in location.distances ?? []"
                                :key="row.destination"
                                class="rounded-card border border-line-200 p-4"
                            >
                                <p
                                    class="text-body-sm font-medium text-ink-900"
                                >
                                    {{ row.destination }}
                                </p>
                                <dl class="mt-3 flex gap-6">
                                    <div>
                                        <dt
                                            class="text-label text-ink-500 uppercase"
                                        >
                                            Jarak
                                        </dt>
                                        <dd
                                            class="mt-0.5 text-body-sm text-ink-900 tabular"
                                        >
                                            {{ row.value }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt
                                            class="text-label text-ink-500 uppercase"
                                        >
                                            Waktu tempuh
                                        </dt>
                                        <dd
                                            class="mt-0.5 text-body-sm text-ink-700 tabular"
                                        >
                                            {{ row.travel }}
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        </ul>

                        <div class="mt-5 hidden overflow-x-auto md:block">
                            <table class="w-full border-collapse text-body-sm">
                                <caption class="sr-only">
                                    Jarak dan waktu tempuh dari Kampung Biatan
                                    Ilir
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

            <aside class="min-w-0 space-y-6">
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
                    <h2 class="text-h4 text-ink-900">Pembagian wilayah</h2>
                    <!-- rukun tetangga and nothing above them: this village has
                         no dusun. -->
                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="n in location.rt_count ?? 5"
                            :key="n"
                            class="rounded-md bg-surface-50 px-3 py-2 text-body-sm text-ink-700 tabular"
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
