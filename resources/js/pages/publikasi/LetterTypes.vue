<script setup lang="ts">
/**
 * the letter-service catalogue behind /services (srs f-02).
 *
 * shows whether a service is visible to the public, how many requests have been
 * filed against it, and offers the two safe actions: hide/show, and edit. a type
 * that has been requested cannot be deleted — the server refuses — so the delete
 * button is only offered where it can actually succeed.
 */
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import type { Paginated } from '@/types/sid';

type TypeRow = {
    id: number;
    code: string;
    slug: string;
    name: string;
    description: string | null;
    estimated_days: number;
    fee: string;
    active: boolean;
    signer: string | null;
    submissions: number;
};

const props = defineProps<{
    // deferred, so absent while the shell renders.
    types?: Paginated<TypeRow>;
    filter: { search: string };
    counts: { total: number; active: number };
}>();

const search = ref(props.filter.search);
const processing = ref(false);
const deleteId = ref<number | null>(null);

function applyFilter(): void {
    router.get(
        '/publikasi/letter-types',
        { search: search.value || undefined },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function toggle(id: number): void {
    processing.value = true;
    router.post(
        `/publikasi/letter-types/${id}/toggle`,
        {},
        { preserveScroll: true, onFinish: () => (processing.value = false) },
    );
}

function destroy(): void {
    if (deleteId.value === null) {
        return;
    }

    processing.value = true;
    router.delete(`/publikasi/letter-types/${deleteId.value}`, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            deleteId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Katalog Layanan E-Surat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Katalog layanan e-surat"
            description="Jenis surat yang dapat diajukan warga, beserta persyaratan dan pertanyaan pada formulirnya."
        >
            <template #actions>
                <Link
                    href="/publikasi/letter-types/new"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-cta-600 px-5 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper"
                >
                    <Plus :size="18" :stroke-width="2" aria-hidden="true" />
                    Tambah jenis surat
                </Link>
            </template>
        </DashboardHeader>

        <div class="grid gap-4 sm:grid-cols-2">
            <SummaryCard
                label="Total jenis surat"
                :value="counts.total"
                icon="file-text"
            />
            <SummaryCard
                label="Tampil di portal"
                :value="counts.active"
                icon="circle-check-big"
            />
        </div>

        <form
            class="flex w-full items-center gap-2"
            @submit.prevent="applyFilter"
        >
            <input
                v-model="search"
                type="search"
                placeholder="Cari nama atau kode surat…"
                class="h-11 min-w-0 flex-1 rounded-md border border-line-300 bg-white px-3 text-body-sm sm:h-9 sm:w-64 sm:flex-none"
            />
            <button
                type="submit"
                class="inline-flex h-11 shrink-0 items-center rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-9"
            >
                Cari
            </button>
        </form>

        <Deferred data="types">
            <template #fallback>
                <SkeletonList
                    :rows="6"
                    :columns="4"
                    label="Memuat katalog layanan"
                />
            </template>

            <template v-if="types">
                <div v-if="types.data.length" class="space-y-3">
                    <article
                        v-for="type in types.data"
                        :key="type.id"
                        class="rounded-card border border-line-200 bg-white p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-xs font-semibold tracking-wide text-brand-600 uppercase tabular"
                                    >
                                        {{ type.code }}
                                    </span>
                                    <StatusChip
                                        :label="
                                            type.active
                                                ? 'Tampil'
                                                : 'Disembunyikan'
                                        "
                                        :tone="type.active ? 'valid' : 'draft'"
                                        :icon="
                                            type.active
                                                ? 'circle-check-big'
                                                : 'eye-off'
                                        "
                                        size="sm"
                                    />
                                </div>
                                <p
                                    class="mt-1 text-body font-semibold text-ink-900"
                                >
                                    {{ type.name }}
                                </p>
                                <p
                                    v-if="type.description"
                                    class="mt-0.5 line-clamp-2 text-body-sm text-ink-500"
                                >
                                    {{ type.description }}
                                </p>
                                <p class="mt-1 text-body-sm text-ink-500">
                                    {{ type.estimated_days }} hari ·
                                    {{ type.fee }}
                                    <span v-if="type.signer">
                                        · {{ type.signer }}</span
                                    >
                                    · {{ type.submissions }} pengajuan
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    :disabled="processing"
                                    :title="
                                        type.active
                                            ? 'Sembunyikan dari portal'
                                            : 'Tampilkan di portal'
                                    "
                                    class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-ink-600 hover:border-brand-500 hover:text-brand-700 disabled:opacity-50 sm:size-9"
                                    @click="toggle(type.id)"
                                >
                                    <EyeOff
                                        v-if="type.active"
                                        :size="17"
                                        :stroke-width="1.5"
                                        aria-hidden="true"
                                    />
                                    <Eye
                                        v-else
                                        :size="17"
                                        :stroke-width="1.5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">
                                        {{
                                            type.active
                                                ? 'Sembunyikan'
                                                : 'Tampilkan'
                                        }}
                                    </span>
                                </button>
                                <Link
                                    :href="`/publikasi/letter-types/${type.id}/edit`"
                                    title="Sunting"
                                    class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-ink-600 hover:border-brand-500 hover:text-brand-700 sm:size-9"
                                >
                                    <Pencil
                                        :size="17"
                                        :stroke-width="1.5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">Sunting</span>
                                </Link>
                                <!-- only offered when it can succeed: the server
                                     refuses to delete a type with history. -->
                                <button
                                    v-if="type.submissions === 0"
                                    type="button"
                                    title="Hapus"
                                    class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-destructive hover:bg-state-reject-bg sm:size-9"
                                    @click="deleteId = type.id"
                                >
                                    <Trash2
                                        :size="17"
                                        :stroke-width="1.5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">Hapus</span>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada jenis surat"
                    message="Tambahkan jenis surat agar warga dapat mengajukannya dari portal."
                    icon="file-text"
                />

                <Pagination
                    class="mt-4"
                    :links="types.links"
                    :from="types.from"
                    :to="types.to"
                    :total="types.total"
                />
            </template>
        </Deferred>
    </div>

    <!-- Delete confirmation -->
    <div
        v-if="deleteId !== null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/40 p-4"
        @click.self="deleteId = null"
    >
        <div
            class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-lg sm:p-6"
        >
            <h2 class="text-h4 text-ink-900">Hapus jenis surat?</h2>
            <p class="mt-2 text-body-sm text-ink-700">
                Jenis surat ini belum pernah diajukan warga, jadi dapat dihapus
                permanen beserta persyaratan dan pertanyaan formulirnya.
            </p>
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <button
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50 sm:h-10"
                    @click="deleteId = null"
                >
                    Batal
                </button>
                <button
                    type="button"
                    :disabled="processing"
                    class="inline-flex h-11 items-center rounded-md bg-destructive px-4 font-semibold text-paper hover:opacity-90 disabled:opacity-50 sm:h-10"
                    @click="destroy"
                >
                    Hapus
                </button>
            </div>
        </div>
    </div>
</template>
