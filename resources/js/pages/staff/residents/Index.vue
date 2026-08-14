<script setup lang="ts">
import { Deferred, Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, Search, Upload, UserPlus } from '@lucide/vue';
import { onMounted, onUnmounted, ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import { postDownload } from '@/lib/download';
import type { Paginated } from '@/types/sid';

type ResidentRow = {
    id: number;
    name: string;
    nik: string;
    gender: string | null;
    age: number | null;
    rt: string | null;
    occupation: string | null;
    residency_status: string;
};

/** one column of the import contract, described for the operator. */
type SheetColumn = {
    label: string;
    required: boolean;
    hint: string;
    aliases: string;
};

/** the report the server sends back after an import attempt. */
type ImportResult = {
    imported: number;
    read: number;
    skipped: number;
    errors: { row: number; messages: string[] }[];
    missing_columns: string[];
    unknown_columns: string[];
};

const props = defineProps<{
    // deferred, so absent while the shell renders.
    residents?: Paginated<ResidentRow>;
    filter: Record<string, string>;
    choices: Record<string, string[]>;
    statistics: {
        total: number;
        male: number;
        female: number;
        families: number;
        by_rt: { label: string; total: number }[];
    };
    sheet: SheetColumn[];
}>();

const search = ref(props.filter.search ?? '');
const advancedFilter = ref(false);

/**
 * re-query with the search box and one filter changed.
 *
 * the params are rebuilt from `filter` alone, which never carries `page`, so a
 * narrowed register always opens at page 1 rather than at a page that may no
 * longer exist.
 */
function apply(patch: Record<string, string> = {}): void {
    router.get(
        '/staff/residents',
        { ...props.filter, search: search.value || undefined, ...patch },
        { preserveScroll: true, preserveState: true },
    );
}

/*
 * export. this one cannot go through inertia: the response is a spreadsheet,
 * and inertia would throw the body away expecting a page object. see
 * lib/download.ts.
 */
const exportModal = ref(false);
const exportPurpose = ref('');
const exportError = ref('');
const exporting = ref(false);

async function submitExport(): Promise<void> {
    exporting.value = true;
    exportError.value = '';

    const failure = await postDownload(
        '/staff/residents/export',
        { ...props.filter, search: search.value, purpose: exportPurpose.value },
        'data-warga.xlsx',
    );

    exporting.value = false;

    if (failure) {
        exportError.value = failure.message;

        return;
    }

    exportModal.value = false;
    exportPurpose.value = '';
}

/*
 * import. the upload itself is an ordinary inertia post, but the report it
 * produces is too structured for the errors bag, so the server flashes it and
 * we pick it up off the flash event.
 */
const importModal = ref(false);
const importColumns = ref(false);
const importResult = ref<ImportResult | null>(null);
const importForm = useForm<{ file: File | null }>({ file: null });

function openImport(): void {
    importResult.value = null;
    importForm.reset();
    importForm.clearErrors();
    importModal.value = true;
}

function pickFile(event: Event): void {
    importForm.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submitImport(): void {
    importForm.post('/staff/residents/import', {
        preserveScroll: true,
        onSuccess: () => {
            // only a completely clean import closes the dialog. a partial one
            // stays open on purpose — rows were dropped, and the list of which
            // ones is the whole point of the screen. closing it would leave the
            // operator with a toast that scrolls away in four seconds.
            const result = importResult.value;

            if (result && result.errors.length === 0 && result.imported > 0) {
                importModal.value = false;
                importForm.reset();
            }
        },
    });
}

let stopListening: (() => void) | undefined;

onMounted(() => {
    stopListening = router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const result = flash?.importResult as ImportResult | undefined;

        if (result) {
            importResult.value = result;
        }
    });
});

onUnmounted(() => stopListening?.());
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
                    @click="openImport"
                >
                    <Upload :size="17" :stroke-width="1.5" aria-hidden="true" />
                    Impor
                </button>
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
            <!-- this counts family cards, not heads of household: the register
                 does not record who heads a family, because there is no
                 reliable way to decide it. the label now says what the number
                 is. -->
            <SummaryCard
                label="Kartu keluarga"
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
                        for="fl-rt"
                        class="block text-label text-ink-700 uppercase"
                        >RT</label
                    >
                    <select
                        id="fl-rt"
                        :value="filter.rt ?? ''"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        @change="
                            apply({
                                rt: ($event.target as HTMLSelectElement).value,
                            })
                        "
                    >
                        <option value="">Semua RT</option>
                        <option v-for="d in choices.rt" :key="d" :value="d">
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

        <Deferred data="residents">
            <template #fallback>
                <SkeletonList
                    :rows="8"
                    :columns="4"
                    label="Memuat data warga"
                />
            </template>

            <template v-if="residents">
                <!-- Table -->
                <div
                    v-if="residents.data.length"
                    class="overflow-hidden rounded-card border border-line-200 bg-white"
                >
                    <table
                        class="hidden w-full border-collapse text-body-sm md:table"
                    >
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
                                    RT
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
                                @click="
                                    router.visit(`/staff/residents/${r.id}`)
                                "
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
                                <td class="px-4 py-3.5 text-ink-700">
                                    {{ r.gender }}
                                </td>
                                <td
                                    class="px-4 py-3.5 text-right text-ink-700 tabular"
                                >
                                    {{ r.age ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5 text-ink-700">
                                    {{ r.rt ?? '—' }}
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
                                <p
                                    class="mt-0.5 text-body-sm text-ink-500 tabular"
                                >
                                    {{ r.nik }} · {{ r.gender }} ·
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
            </template>
        </Deferred>
    </div>

    <!-- Export purpose (BR-07) -->
    <Teleport to="body">
        <div
            v-if="exportModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="export-title"
            @click.self="exportModal = false"
            @keydown.esc="exportModal = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 id="export-title" class="text-h3 text-ink-900">
                    Ekspor data warga
                </h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Berkas .xlsx berisi baris yang sedang tampil, mengikuti
                    pencarian dan filter yang aktif. Ekspor data pribadi wajib
                    mencantumkan tujuan penggunaan dan dicatat pada log audit.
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
                        v-model="exportPurpose"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body focus:border-brand-500 focus:outline-none"
                        placeholder="Contoh: penyusunan data penerima bantuan sosial tahun 2026"
                    />
                    <p
                        v-if="exportError"
                        class="mt-1 text-body-sm text-destructive"
                    >
                        {{ exportError }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="exportModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="exporting"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="submitExport"
                    >
                        {{ exporting ? 'Menyiapkan berkas…' : 'Catat & unduh' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- Bulk import (F-06.2) -->
    <Teleport to="body">
        <div
            v-if="importModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="import-title"
            @click.self="importModal = false"
            @keydown.esc="importModal = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 id="import-title" class="text-h3 text-ink-900">
                    Impor data warga
                </h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Unggah berkas <strong>.xlsx</strong> atau
                    <strong>.csv</strong>. Urutan kolom bebas — kolom dikenali
                    dari judulnya, bukan posisinya. Berkas hanya disimpan bila
                    seluruh barisnya lengkap dan sah; bila ada satu baris yang
                    bermasalah, tidak ada data yang ditulis.
                </p>

                <a
                    href="/staff/residents/import/template"
                    class="mt-3 inline-flex items-center gap-2 text-body-sm font-semibold text-brand-700 hover:underline"
                >
                    <Download
                        :size="16"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Unduh template .xlsx
                </a>

                <div class="mt-4">
                    <label
                        for="import-file"
                        class="block text-label text-ink-700 uppercase"
                    >
                        Berkas <span class="text-destructive">*</span>
                    </label>
                    <input
                        id="import-file"
                        type="file"
                        accept=".xlsx,.csv,text/csv"
                        class="hover:file:bg-surface-200 mt-1.5 block w-full cursor-pointer rounded-md border border-line-300 bg-white text-body-sm text-ink-700 file:mr-3 file:cursor-pointer file:border-0 file:bg-surface-100 file:px-4 file:py-2.5 file:text-body-sm file:font-semibold file:text-ink-700"
                        @change="pickFile"
                    />
                    <p
                        v-if="importForm.errors.file"
                        class="mt-1 text-body-sm break-words text-destructive"
                    >
                        {{ importForm.errors.file }}
                    </p>
                </div>

                <!-- the column contract, straight from the server so this list
                     cannot drift away from what the importer accepts. -->
                <button
                    type="button"
                    class="mt-4 text-body-sm font-semibold text-brand-700 hover:underline"
                    :aria-expanded="importColumns"
                    aria-controls="import-columns"
                    @click="importColumns = !importColumns"
                >
                    {{ importColumns ? 'Sembunyikan' : 'Lihat' }} daftar kolom
                    yang dikenali
                </button>

                <div
                    v-if="importColumns"
                    id="import-columns"
                    class="mt-3 overflow-hidden rounded-md border border-line-200"
                >
                    <div class="max-h-64 overflow-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="bg-surface-50">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-3 py-2 font-semibold text-ink-900"
                                    >
                                        Judul kolom
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-2 font-semibold text-ink-900"
                                    >
                                        Keterangan
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="column in sheet"
                                    :key="column.label"
                                    class="border-t border-line-200 align-top"
                                >
                                    <td class="px-3 py-2">
                                        <span class="font-medium text-ink-900">
                                            {{ column.label }}
                                        </span>
                                        <span
                                            v-if="column.required"
                                            class="text-destructive"
                                            >*</span
                                        >
                                        <p
                                            class="mt-0.5 break-words text-ink-500"
                                        >
                                            Alias: {{ column.aliases }}
                                        </p>
                                    </td>
                                    <td
                                        class="px-3 py-2 break-words text-ink-700"
                                    >
                                        {{ column.hint || '—' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- the report from the last attempt.

                     three outcomes read differently on purpose. a partial load
                     is amber, not red: rows went in, and calling that a failure
                     would push an operator to upload the file again and create
                     duplicates. a file with no usable row, or a missing column,
                     is red. -->
                <div
                    v-if="
                        importResult &&
                        !importResult.missing_columns.length &&
                        importResult.skipped
                    "
                    class="mt-4 rounded-md p-3"
                    :class="
                        importResult.imported
                            ? 'border border-state-review-bg bg-state-review-bg/40'
                            : 'border border-destructive/30 bg-destructive/5'
                    "
                >
                    <p
                        class="text-body-sm font-semibold"
                        :class="
                            importResult.imported
                                ? 'text-state-review-fg'
                                : 'text-destructive'
                        "
                    >
                        <template v-if="importResult.imported">
                            {{ importResult.imported }} baris diimpor,
                            {{ importResult.skipped }} baris dilewati.
                        </template>
                        <template v-else>
                            Tidak ada baris yang dapat diimpor dari
                            {{ importResult.read }} baris yang dibaca.
                        </template>
                    </p>

                    <p class="mt-1 text-body-sm break-words text-ink-700">
                        Baris berikut tidak disimpan. Perbaiki lalu unggah ulang
                        baris itu saja — baris yang sudah masuk tidak perlu
                        diunggah lagi.
                    </p>

                    <ul
                        class="mt-2 max-h-56 space-y-1.5 overflow-auto text-body-sm text-ink-700"
                    >
                        <li
                            v-for="error in importResult.errors"
                            :key="error.row"
                            class="break-words"
                        >
                            <span
                                v-if="error.row"
                                class="font-medium text-ink-900 tabular"
                                >Baris {{ error.row }}:</span
                            >
                            {{ error.messages.join(' ') }}
                        </li>
                    </ul>
                </div>

                <!-- the wrong file, or a renamed header: nothing was imported
                     and no row list would help. -->
                <div
                    v-else-if="importResult?.missing_columns.length"
                    class="mt-4 rounded-md border border-destructive/30 bg-destructive/5 p-3"
                >
                    <p class="text-body-sm font-semibold text-destructive">
                        Berkas ditolak — kolom wajib tidak ditemukan.
                    </p>
                    <p class="mt-2 text-body-sm break-words text-ink-700">
                        Tidak ditemukan:
                        <strong>{{
                            importResult.missing_columns.join(', ')
                        }}</strong
                        >. Tidak ada data yang disimpan.
                    </p>
                </div>

                <div
                    v-else-if="importResult?.imported"
                    class="mt-4 rounded-md border border-state-valid-bg bg-state-valid-bg/40 p-3"
                >
                    <p class="text-body-sm font-semibold text-state-valid-fg">
                        {{ importResult.imported }} baris berhasil diimpor
                        seluruhnya.
                    </p>
                </div>

                <p
                    v-if="importResult?.unknown_columns.length"
                    class="mt-3 text-xs break-words text-ink-500"
                >
                    Kolom berikut diabaikan karena tidak dikenali:
                    {{ importResult.unknown_columns.join(', ') }}.
                </p>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="importModal = false"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        :disabled="importForm.processing || !importForm.file"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="submitImport"
                    >
                        {{
                            importForm.processing
                                ? 'Mengunggah…'
                                : 'Unggah & impor'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
