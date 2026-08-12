<script setup lang="ts">
/**
 * the archive of finished requests (srs f-05).
 *
 * read-only by design. an archived request is the office's record of what was
 * issued, so this screen looks things up and never changes them.
 */
import { Deferred, Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import type { Paginated } from '@/types/sid';

type ArchiveRow = {
    letter_no: string;
    ticket_no: string;
    type: string;
    classification: string;
    applicant: string;
    signer: string;
    issued_date: string;
    valid: boolean;
    status: string;
};

const props = defineProps<{
    // deferred, so absent while the shell renders.
    archive?: Paginated<ArchiveRow>;
    types: { slug: string; name: string }[];
    years: number[];
    filter: Record<string, string>;
    summary: { total: number; this_year: number; valid: number };
}>();

const search = ref(props.filter.search ?? '');

function apply(patch: Record<string, string> = {}): void {
    router.get(
        '/staff/archive',
        { ...props.filter, search: search.value || undefined, ...patch },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head title="Arsip Surat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Arsip surat terbit"
            description="Buku register surat keluar dan repositori seluruh surat yang telah diterbitkan."
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <SummaryCard
                label="Total surat terbit"
                :value="summary.total"
                icon="archive"
            />
            <SummaryCard
                label="Terbit tahun ini"
                :value="summary.this_year"
                icon="file-check"
            />
            <SummaryCard
                label="Masih berlaku"
                :value="summary.valid"
                icon="circle-check-big"
            />
        </div>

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
                <label for="search-archive" class="sr-only"
                    >Cari nomor surat, tiket, atau nama pemohon</label
                >
                <input
                    id="search-archive"
                    v-model="search"
                    type="search"
                    placeholder="Cari nomor surat, tiket, atau nama…"
                    class="h-11 w-full rounded-md border border-line-300 bg-white pr-3 pl-10 text-body-sm focus:border-brand-500 focus:outline-none"
                />
            </form>
            <select
                :value="filter.type ?? ''"
                aria-label="Jenis surat"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({ type: ($event.target as HTMLSelectElement).value })
                "
            >
                <option value="">Semua jenis</option>
                <option v-for="t in types" :key="t.slug" :value="t.slug">
                    {{ t.name }}
                </option>
            </select>
            <select
                :value="filter.year ?? ''"
                aria-label="Tahun terbit"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({ year: ($event.target as HTMLSelectElement).value })
                "
            >
                <option value="">Semua tahun</option>
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
        </div>

        <Deferred data="archive">
            <template #fallback>
                <SkeletonList
                    :rows="8"
                    :columns="4"
                    label="Memuat arsip surat"
                />
            </template>

            <template v-if="archive">
                <div
                    v-if="archive.data.length"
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
                                    Nomor surat
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-ink-900"
                                >
                                    Jenis
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-ink-900"
                                >
                                    Pemohon
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-ink-900"
                                >
                                    Terbit
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-ink-900"
                                >
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="a in archive.data"
                                :key="a.letter_no"
                                class="border-b border-line-200 last:border-0"
                            >
                                <td
                                    class="px-4 py-3.5 font-medium text-ink-900 tabular"
                                >
                                    {{ a.letter_no }}
                                </td>
                                <td class="px-4 py-3.5 text-ink-700">
                                    {{ a.type }}
                                </td>
                                <td class="px-4 py-3.5 text-ink-700">
                                    {{ a.applicant }}
                                </td>
                                <td class="px-4 py-3.5 text-ink-500">
                                    {{ a.issued_date }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            a.valid
                                                ? 'bg-state-valid-bg text-state-valid-fg'
                                                : 'bg-state-reject-bg text-state-reject-fg'
                                        "
                                    >
                                        {{
                                            a.valid
                                                ? 'Berlaku'
                                                : 'Tidak berlaku'
                                        }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <ul class="divide-y divide-line-200 md:hidden">
                        <li
                            v-for="a in archive.data"
                            :key="a.letter_no"
                            class="px-4 py-4"
                        >
                            <p
                                class="text-body-sm font-medium text-ink-900 tabular"
                            >
                                {{ a.letter_no }}
                            </p>
                            <p class="mt-0.5 text-body-sm text-ink-500">
                                {{ a.type }} · {{ a.applicant }} ·
                                {{ a.issued_date }}
                            </p>
                        </li>
                    </ul>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada surat terbit"
                    message="Surat yang telah ditandatangani akan terarsip di sini."
                    icon="archive"
                />

                <Pagination
                    :links="archive.links"
                    :from="archive.from"
                    :to="archive.to"
                    :total="archive.total"
                />
            </template>
        </Deferred>
    </div>
</template>
