<script setup lang="ts">
/**
 * staff publikasi content list (srs f-01.7).
 *
 * lists every editorial item — news, products, tourism — with quick filters,
 * a one-click publish toggle, and edit/delete actions. drafts are marked so it
 * is obvious what the public cannot yet see.
 */
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ContentImage from '@/components/sid/ContentImage.vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import type { Paginated } from '@/types/sid';

type ContentRow = {
    id: number;
    type: string;
    type_label: string;
    title: string;
    slug: string;
    category: string | null;
    status: string;
    published: boolean;
    image: string | null;
    published_at: string | null;
    updated: string | null;
};

const props = defineProps<{
    // deferred, so absent while the shell renders.
    items?: Paginated<ContentRow>;
    types: { value: string; label: string }[];
    filter: { type: string; status: string; search: string };
    counts: { total: number; published: number; draft: number };
}>();

const search = ref(props.filter.search);
const processing = ref(false);
const deleteId = ref<number | null>(null);

/** re-query keeping the other active filters intact. */
function applyFilter(patch: Record<string, string>): void {
    router.get(
        '/publikasi/content',
        { ...props.filter, ...patch },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function togglePublish(id: number): void {
    processing.value = true;
    router.post(
        `/publikasi/content/${id}/publish`,
        {},
        { preserveScroll: true, onFinish: () => (processing.value = false) },
    );
}

function destroy(): void {
    if (deleteId.value === null) {
        return;
    }

    processing.value = true;
    router.delete(`/publikasi/content/${deleteId.value}`, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            deleteId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Kelola Konten" />

    <div class="space-y-6">
        <DashboardHeader
            title="Kelola konten portal"
            description="Berita, produk, dan destinasi wisata yang tampil di portal publik kampung."
        >
            <template #actions>
                <Link
                    href="/publikasi/content/new"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-cta-600 px-5 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper"
                >
                    <Plus :size="18" :stroke-width="2" aria-hidden="true" />
                    Tulis konten
                </Link>
            </template>
        </DashboardHeader>

        <div class="grid gap-4 sm:grid-cols-3">
            <SummaryCard
                label="Total konten"
                :value="counts.total"
                icon="newspaper"
            />
            <SummaryCard
                label="Terpublikasi"
                :value="counts.published"
                icon="circle-check-big"
            />
            <SummaryCard label="Draf" :value="counts.draft" icon="pencil" />
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                    :class="
                        filter.type === '' || filter.type === 'all'
                            ? 'border-brand-600 bg-brand-600 text-paper'
                            : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                    "
                    @click="applyFilter({ type: 'all' })"
                >
                    Semua jenis
                </button>
                <button
                    v-for="t in types"
                    :key="t.value"
                    type="button"
                    class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                    :class="
                        filter.type === t.value
                            ? 'border-brand-600 bg-brand-600 text-paper'
                            : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                    "
                    @click="applyFilter({ type: t.value })"
                >
                    {{ t.label }}
                </button>
            </div>

            <select
                :value="filter.status || 'all'"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm text-ink-700 sm:h-9"
                @change="
                    applyFilter({
                        status: ($event.target as HTMLSelectElement).value,
                    })
                "
            >
                <option value="all">Semua status</option>
                <option value="published">Terpublikasi</option>
                <option value="draft">Draf</option>
            </select>

            <form
                class="flex w-full items-center gap-2 sm:ml-auto sm:w-auto"
                @submit.prevent="applyFilter({ search })"
            >
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari judul…"
                    class="h-11 min-w-0 flex-1 rounded-md border border-line-300 bg-white px-3 text-body-sm sm:h-9 sm:w-52 sm:flex-none"
                />
                <button
                    type="submit"
                    class="inline-flex h-11 shrink-0 items-center rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-9"
                >
                    Cari
                </button>
            </form>
        </div>

        <Deferred data="items">
            <template #fallback>
                <SkeletonList
                    :rows="6"
                    :columns="3"
                    thumbnail
                    label="Memuat konten"
                />
            </template>

            <template v-if="items">
                <!-- List -->
                <div v-if="items.data.length" class="space-y-3">
                    <article
                        v-for="item in items.data"
                        :key="item.id"
                        class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-card border border-line-200 bg-white p-4 sm:flex-nowrap"
                    >
                        <div class="w-20 shrink-0 sm:w-24">
                            <ContentImage
                                :src="item.image"
                                :alt="item.title"
                                ratio="aspect-[4/3]"
                            />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-xs font-semibold tracking-wide text-brand-600 uppercase"
                                >
                                    {{ item.type_label }}
                                </span>
                                <StatusChip
                                    :label="item.published ? 'Terbit' : 'Draf'"
                                    :tone="item.published ? 'valid' : 'draft'"
                                    :icon="
                                        item.published
                                            ? 'circle-check-big'
                                            : 'pencil'
                                    "
                                    size="sm"
                                />
                            </div>
                            <!-- two lines on a phone, one truncated line once the row
                             is wide enough to keep the list scannable. -->
                            <p
                                class="mt-1 line-clamp-2 text-body font-semibold text-ink-900 sm:truncate"
                            >
                                {{ item.title }}
                            </p>
                            <p class="mt-0.5 text-body-sm text-ink-500">
                                <span v-if="item.category"
                                    >{{ item.category }} ·
                                </span>
                                <span v-if="item.published_at"
                                    >Terbit {{ item.published_at }} ·
                                </span>
                                Diperbarui {{ item.updated }}
                            </p>
                        </div>

                        <!-- the three actions take a row of their own on a phone.
                         sharing one row with the thumbnail and the title left the
                         title about 24px wide, since `flex-1` yields all its space
                         to the fixed-width siblings before the row ever wraps. -->
                        <div
                            class="flex w-full shrink-0 items-center gap-1.5 border-t border-line-200 pt-3 sm:w-auto sm:border-0 sm:pt-0"
                        >
                            <button
                                type="button"
                                :disabled="processing"
                                :title="
                                    item.published
                                        ? 'Sembunyikan dari portal'
                                        : 'Publikasikan'
                                "
                                class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-ink-600 hover:border-brand-500 hover:text-brand-700 disabled:opacity-50 sm:size-9"
                                @click="togglePublish(item.id)"
                            >
                                <EyeOff
                                    v-if="item.published"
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
                                <span class="sr-only">{{
                                    item.published
                                        ? 'Sembunyikan'
                                        : 'Publikasikan'
                                }}</span>
                            </button>
                            <Link
                                :href="`/publikasi/content/${item.id}/edit`"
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
                            <button
                                type="button"
                                title="Hapus"
                                class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-destructive hover:bg-state-reject-bg sm:size-9"
                                @click="deleteId = item.id"
                            >
                                <Trash2
                                    :size="17"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus</span>
                            </button>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada konten pada tampilan ini"
                    message="Ubah filter, atau tulis konten baru."
                    icon="newspaper"
                />

                <Pagination
                    :links="items.links"
                    :from="items.from"
                    :to="items.to"
                    :total="items.total"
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
            <h2 class="text-h4 text-ink-900">Hapus konten?</h2>
            <p class="mt-2 text-body-sm text-ink-600">
                Konten yang dihapus tidak dapat dikembalikan dan akan hilang
                dari portal publik.
            </p>
            <div class="mt-5 flex justify-end gap-2">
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
                    Hapus konten
                </button>
            </div>
        </div>
    </div>
</template>
