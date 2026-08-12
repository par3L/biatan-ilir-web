<script setup lang="ts">
/**
 * a ketua rt's read-only view of their own rt (srs §3.1 — rt scope).
 *
 * the scope is fixed to the leader's own rt on the server; this page only
 * displays it. nik is masked — a ketua rt sees who lives in the rt and the
 * household picture, not the office's full confidential identifiers.
 */
import { Deferred, Head, Link } from '@inertiajs/vue3';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import type { Paginated } from '@/types/sid';

type ResidentRow = {
    id: number;
    name: string;
    nik: string;
    gender: string | null;
    age: number | null;
    occupation: string | null;
    family_card_no: string | null;
};

defineProps<{
    ready: boolean;
    area: string | null;
    summary: {
        residents: number;
        families: number;
        male: number;
        female: number;
    } | null;
    residents: Paginated<ResidentRow> | null;
}>();
</script>

<template>
    <Head title="Data Warga RT" />

    <div class="space-y-6">
        <DashboardHeader
            :title="area ? `Warga ${area}` : 'Data warga RT'"
            description="Data warga di wilayah RT yang Anda pimpin. Nomor NIK sengaja disamarkan."
        />

        <!-- No RT scope: the account is not linked to a register entry with an RT -->
        <div
            v-if="!ready"
            class="rounded-card border border-state-review-fg/25 bg-state-review-bg p-6"
        >
            <p class="text-body font-semibold text-ink-900">
                Wilayah RT belum dapat ditentukan
            </p>
            <p class="mt-1 text-body-sm text-ink-700">
                Akun Anda belum tertaut ke data kependudukan yang memuat nomor
                RT. Hubungi operator kampung untuk mencocokkan data Anda
                terlebih dahulu.
            </p>
        </div>

        <template v-else>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard
                    label="Jumlah warga"
                    :value="summary?.residents ?? 0"
                    icon="users"
                />
                <SummaryCard
                    label="Jumlah KK"
                    :value="summary?.families ?? 0"
                    icon="house"
                />
                <SummaryCard
                    label="Laki-laki"
                    :value="summary?.male ?? 0"
                    icon="user"
                />
                <SummaryCard
                    label="Perempuan"
                    :value="summary?.female ?? 0"
                    icon="user"
                />
            </div>

            <Deferred data="residents">
                <template #fallback>
                    <SkeletonList
                        :rows="8"
                        :columns="6"
                        label="Memuat data warga RT"
                    />
                </template>

                <template v-if="residents">
                    <div
                        v-if="residents && residents.data.length"
                        class="overflow-hidden rounded-card border border-line-200 bg-white"
                    >
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-body-sm">
                                <thead
                                    class="border-b border-line-200 bg-surface-50 text-ink-500"
                                >
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">
                                            Nama
                                        </th>
                                        <th class="px-4 py-3 font-semibold">
                                            NIK
                                        </th>
                                        <th class="px-4 py-3 font-semibold">
                                            Usia
                                        </th>
                                        <th class="px-4 py-3 font-semibold">
                                            Pekerjaan
                                        </th>
                                        <th class="px-4 py-3 font-semibold">
                                            No. KK
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line-200">
                                    <tr
                                        v-for="r in residents.data"
                                        :key="r.id"
                                        class="hover:bg-surface-50"
                                    >
                                        <td class="px-4 py-3">
                                            <Link
                                                :href="`/rt/residents/${r.id}`"
                                                class="font-medium text-brand-700 hover:underline"
                                            >
                                                {{ r.name }}
                                            </Link>
                                        </td>
                                        <td
                                            class="px-4 py-3 text-ink-600 tabular"
                                        >
                                            {{ r.nik }}
                                        </td>
                                        <td
                                            class="px-4 py-3 text-ink-600 tabular"
                                        >
                                            {{
                                                r.age !== null
                                                    ? `${r.age} th`
                                                    : '–'
                                            }}
                                        </td>
                                        <td class="px-4 py-3 text-ink-600">
                                            {{ r.occupation ?? '–' }}
                                        </td>
                                        <td
                                            class="px-4 py-3 text-ink-600 tabular"
                                        >
                                            {{ r.family_card_no ?? '–' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-line-200 px-4 py-3">
                            <Pagination
                                :links="residents.links"
                                :from="residents.from"
                                :to="residents.to"
                                :total="residents.total"
                            />
                        </div>
                    </div>

                    <EmptyState
                        v-else
                        title="Belum ada data warga"
                        message="Belum ada warga yang tercatat di RT ini pada basis data kependudukan."
                        icon="users"
                    />
                </template>
            </Deferred>
        </template>
    </div>
</template>
