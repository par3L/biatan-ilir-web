<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StaffTable from '@/components/sid/StaffTable.vue';
import type { Paginated, QueueRow, Tone } from '@/types/sid';

const props = defineProps<{
    // optional: deferred, so it is absent on the first render of the shell.
    queue?: Paginated<QueueRow>;
    statuses: {
        value: string;
        label: string;
        tone: Tone;
        icon: string;
    }[];
    types: { slug: string; name: string }[];
    filter: { status: string; type: string; search: string };
    counts: { queue: number; validation: number };
}>();

const search = ref(props.filter.search);

function apply(patch: Record<string, string>): void {
    router.get(
        '/staff/queue',
        {
            status: props.filter.status || undefined,
            type: props.filter.type || undefined,
            search: search.value || undefined,
            ...patch,
        },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head title="Antrean Verifikasi" />

    <div class="space-y-6">
        <DashboardHeader
            title="Antrean verifikasi"
            description="Periksa kelengkapan berkas, minta perbaikan bila perlu, lalu teruskan untuk ditandatangani."
        />

        <!-- Status filter tabs -->
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                :class="
                    filter.status === ''
                        ? 'border-brand-600 bg-brand-600 text-paper'
                        : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                "
                @click="apply({ status: '' })"
            >
                Perlu ditangani ({{ counts.queue }})
            </button>
            <button
                v-for="s in statuses"
                :key="s.value"
                type="button"
                class="inline-flex h-11 items-center rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                :class="
                    filter.status === s.value
                        ? 'border-brand-600 bg-brand-600 text-paper'
                        : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                "
                @click="apply({ status: s.value })"
            >
                {{ s.label }}
            </button>
        </div>

        <!-- Search + type filter -->
        <div class="flex flex-wrap items-end gap-3">
            <form
                class="relative min-w-[220px] flex-1"
                @submit.prevent="apply({})"
            >
                <Search
                    :size="18"
                    :stroke-width="1.5"
                    class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-ink-400"
                    aria-hidden="true"
                />
                <label for="search-queue" class="sr-only"
                    >Cari nomor tiket atau nama pemohon</label
                >
                <input
                    id="search-queue"
                    v-model="search"
                    type="search"
                    placeholder="Cari nomor tiket atau nama pemohon…"
                    class="h-11 w-full rounded-md border border-line-300 bg-white pr-3 pl-10 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none"
                />
            </form>
            <!-- the wrapper shrink-wraps the select, so capping the select at
                 100% of it does nothing; the row has to be full width on a
                 phone and the select fill it. letter-type names are long. -->
            <div class="w-full sm:w-auto">
                <label for="f-type" class="sr-only">Jenis surat</label>
                <select
                    id="f-type"
                    :value="filter.type"
                    class="h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none sm:w-auto"
                    @change="
                        apply({
                            type: ($event.target as HTMLSelectElement).value,
                        })
                    "
                >
                    <option value="">Semua jenis</option>
                    <option v-for="t in types" :key="t.slug" :value="t.slug">
                        {{ t.name }}
                    </option>
                </select>
            </div>
        </div>

        <!-- the queue arrives as a deferred prop, so this block renders a
             skeleton on first paint and again on every page or filter change
             until the new page of rows lands. -->
        <Deferred data="queue">
            <template #fallback>
                <SkeletonList :rows="8" :columns="4" label="Memuat antrean" />
            </template>

            <template v-if="queue">
                <StaffTable
                    v-if="queue.data.length"
                    :rows="queue.data"
                    base-link="/staff/queue"
                />

                <EmptyState
                    v-else
                    title="Tidak ada pengajuan"
                    message="Semua pengajuan pada tampilan ini sudah tertangani."
                    icon="inbox"
                />

                <Pagination
                    class="mt-4"
                    :links="queue.links"
                    :from="queue.from"
                    :to="queue.to"
                    :total="queue.total"
                />
            </template>
        </Deferred>
    </div>
</template>
