<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, Search, UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import type { Paginated } from '@/types/sid';

type ResidentRow = {
    id: number;
    name: string;
    nik: string;
    gender: string | null;
    age: number | null;
    hamlet: string | null;
    rt: string | null;
    occupation: string | null;
    residency_status: string;
};

const props = defineProps<{
    residents: Paginated<ResidentRow>;
    filter: Record<string, string>;
    choices: Record<string, string[]>;
    statistics: {
        total: number;
        male: number;
        female: number;
        families: number;
        by_hamlet: { label: string; total: number }[];
    };
}>();

const search = ref(props.filter.search ?? '');
const advancedFilter = ref(false);

function apply(patch: Record<string, string> = {}): void {
    router.get(
        '/staff/residents',
        { ...props.filter, search: search.value || undefined, ...patch },
        { preserveScroll: true, preserveState: true },
    );
}

const exportModal = ref(false);
const exportForm = useForm({ purpose: '' });

function submitExport(): void {
    exportForm.post('/staff/residents/export', {
        preserveScroll: true,
        onSuccess: () => {
            exportModal.value = false;
            exportForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Data Warga" />

    <div class="space-y-6">
        <DashboardHeader
            title="Data warga"
            description="Basis data kependudukan Kampung Biatan Ilir."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                    @click="exportModal = true"
                >
                    <Download
                        :size="17"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Ekspor
                </button>
                <Link
                    href="/staff/residents/new"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                >
                    <UserPlus
                        :size="17"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Tambah warga
                </Link>
            </template>
        </DashboardHeader>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <SummaryCard
                label="Total penduduk"
                :value="statistics.total"
                icon="users"
            />
            <SummaryCard
                label="Laki-laki"
                :value="statistics.male"
                icon="users"
            />
            <SummaryCard
                label="Perempuan"
                :value="statistics.female"
                icon="users"
            />
            <SummaryCard
                label="Kepala keluarga"
                :value="statistics.families"
                icon="house"
            />
        </div>

        <!-- Search + filters -->
        <div class="rounded-card border border-line-200 bg-white p-4">
            <div class="flex flex-wrap items-end gap-3">
                <form
                    class="relative min-w-[220px] flex-1"
                    @submit.prevent="apply()"
                >
                    <Search
                        :size="18"
                        :stroke-width="1.5"
                        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-ink-400"
                        aria-hidden="true"
                    />
                    <label for="search-residents" class="sr-only"
                        >Cari berdasarkan NIK, nama, atau nomor KK</label
                    >
                    <input
                        id="search-residents"
                        v-model="search"
                        type="search"
                        placeholder="Cari NIK, nama, atau nomor KK…"
                        class="h-11 w-full rounded-md border border-line-300 bg-white pr-3 pl-10 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none"
                    />
                </form>
                <button
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 text-body-sm font-semibold text-ink-700 hover:bg-surface-50"
                    @click="advancedFilter = !advancedFilter"
                >
                    Filter lanjutan
                </button>
            </div>

            <div
                v-if="advancedFilter"
                class="mt-4 grid gap-3 border-t border-line-200 pt-4 sm:grid-cols-2 lg:grid-cols-4"
            >
                <div>
                    <label
                        for="fl-hamlet"
                        class="block text-label text-ink-700 uppercase"
                        >Dusun</label
                    >
                    <select
                        id="fl-hamlet"
                        :value="filter.hamlet ?? ''"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        @change="
                            apply({
                                hamlet: ($event.target as HTMLSelectElement)
                                    .value,
                            })
                        "
                    >
                        <option value="">Semua dusun</option>
                        <option v-for="d in choices.hamlet" :key="d" :value="d">
                            {{ d }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        for="fl-gender"
                        class="block text-label text-ink-700 uppercase"
                        >Jenis kelamin</label
                    >
                    <select
                        id="fl-gender"
                        :value="filter.gender ?? ''"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        @change="
                            apply({
                                gender: ($event.target as HTMLSelectElement)
                                    .value,
                            })
                        "
                    >
                        <option value="">Semua</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label
                        for="fl-education"
                        class="block text-label text-ink-700 uppercase"
                        >Pendidikan</label
                    >
                    <select
                        id="fl-education"
                        :value="filter.education ?? ''"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        @change="
                            apply({
                                education: ($event.target as HTMLSelectElement)
                                    .value,
                            })
                        "
                    >
                        <option value="">Semua</option>
                        <option
                            v-for="p in choices.education"
                            :key="p"
                            :value="p"
                        >
                            {{ p }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        for="fl-status"
                        class="block text-label text-ink-700 uppercase"
                        >Status penduduk</label
                    >
                    <select
                        id="fl-status"
                        :value="filter.residency_status ?? ''"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        @change="
                            apply({
                                residency_status: (
                                    $event.target as HTMLSelectElement
                                ).value,
                            })
                        "
                    >
                        <option value="">Semua</option>
                        <option
                            v-for="s in choices.residency_status"
                            :key="s"
                            :value="s"
                        >
                            {{ s }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div
            v-if="residents.data.length"
            class="overflow-hidden rounded-card border border-line-200 bg-white"
        >
            <table class="hidden w-full border-collapse text-body-sm md:table">
                <thead>
                    <tr
                        class="border-b border-line-200 bg-surface-50 text-left"
                    >
                        <th
                            scope="col"
                            class="px-4 py-3 font-semibold text-ink-900"
                        >
                            Nama
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 font-semibold text-ink-900"
                        >
                            NIK
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 font-semibold text-ink-900"
                        >
                            L/P
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 text-right font-semibold text-ink-900"
                        >
                            Usia
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 font-semibold text-ink-900"
                        >
                            Dusun
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 font-semibold text-ink-900"
                        >
                            Pekerjaan
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="r in residents.data"
                        :key="r.id"
                        class="cursor-pointer border-b border-line-200 last:border-0 hover:bg-surface-50"
                        @click="router.visit(`/staff/residents/${r.id}`)"
                    >
                        <td class="px-4 py-3.5">
                            <Link
                                :href="`/staff/residents/${r.id}`"
                                class="font-medium text-brand-700 hover:underline"
                            >
                                {{ r.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3.5 text-ink-700 tabular">
                            {{ r.nik }}
                        </td>
                        <td class="px-4 py-3.5 text-ink-700">{{ r.gender }}</td>
                        <td class="px-4 py-3.5 text-right text-ink-700 tabular">
                            {{ r.age ?? '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-ink-700">
                            {{ r.hamlet }} {{ r.rt }}
                        </td>
                        <td class="px-4 py-3.5 text-ink-700">
                            {{ r.occupation ?? '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <ul class="divide-y divide-line-200 md:hidden">
                <li v-for="r in residents.data" :key="r.id">
                    <Link
                        :href="`/staff/residents/${r.id}`"
                        class="block px-4 py-4 hover:bg-surface-50"
                    >
                        <p class="text-body font-medium text-ink-900">
                            {{ r.name }}
                        </p>
                        <p class="mt-0.5 text-body-sm text-ink-500 tabular">
                            {{ r.nik }} · {{ r.gender }} · {{ r.hamlet }}
                            {{ r.rt }}
                        </p>
                    </Link>
                </li>
            </ul>
        </div>

        <EmptyState
            v-else
            title="Tidak ada data warga yang cocok"
            message="Coba ubah kata kunci atau filter pencarian."
            icon="users"
        />

        <Pagination
            :links="residents.links"
            :from="residents.from"
            :to="residents.to"
            :total="residents.total"
        />
    </div>

    <!-- Export purpose (BR-07) -->
    <Teleport to="body">
        <div
            v-if="exportModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="exportModal = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Ekspor data warga</h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Ekspor data pribadi wajib mencantumkan tujuan penggunaan dan
                    akan dicatat pada log audit.
                </p>
                <div class="mt-4">
                    <label
                        for="export-purpose"
                        class="block text-label text-ink-700 uppercase"
                    >
                        Tujuan penggunaan
                        <span class="text-destructive">*</span>
                    </label>
                    <textarea
                        id="export-purpose"
                        v-model="exportForm.purpose"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body focus:border-brand-500 focus:outline-none"
                        placeholder="Contoh: penyusunan data penerima bantuan sosial tahun 2026"
                    />
                    <p
                        v-if="exportForm.errors.purpose"
                        class="mt-1 text-body-sm text-destructive"
                    >
                        {{ exportForm.errors.purpose }}
                    </p>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="exportModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="exportForm.processing"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="submitExport"
                    >
                        Catat & ekspor
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
