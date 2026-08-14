<script setup lang="ts">
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Paginated, SubmissionSummary, Tone } from '@/types/sid';

const props = defineProps<{
    // deferred, so absent while the shell renders.
    submissions?: Paginated<SubmissionSummary>;
    statuses: {
        value: string;
        label: string;
        tone: Tone;
        icon: string;
    }[];
    filter: { status: string; from: string; to: string };
}>();

const status = ref(props.filter.status);
const from = ref(props.filter.from);
const to = ref(props.filter.to);

function apply(): void {
    router.get(
        '/submissions',
        {
            status: status.value || undefined,
            from: from.value || undefined,
            to: to.value || undefined,
        },
        { preserveScroll: true, preserveState: true },
    );
}

const hasFilter = computed(() =>
    Boolean(status.value || from.value || to.value),
);

function reset(): void {
    status.value = '';
    from.value = '';
    to.value = '';
    apply();
}
</script>

<template>
    <Head title="Pengajuan Saya" />

    <div class="space-y-6">
        <DashboardHeader
            title="Pengajuan saya"
            description="Seluruh surat yang pernah Anda ajukan beserta statusnya."
        >
            <template #actions>
                <Link
                    href="/submissions/new"
                    class="inline-flex h-11 items-center rounded-md bg-cta-600 px-5 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper"
                >
                    Ajukan surat baru
                </Link>
            </template>
        </DashboardHeader>

        <!-- Filters -->
        <div
            class="flex flex-wrap items-end gap-3 rounded-card border border-line-200 bg-white p-4"
        >
            <div class="min-w-[180px] flex-1">
                <label
                    for="f-status"
                    class="block text-label text-ink-700 uppercase"
                    >Status</label
                >
                <select
                    id="f-status"
                    v-model="status"
                    class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none"
                    @change="apply"
                >
                    <option value="">Semua status</option>
                    <option
                        v-for="s in statuses"
                        :key="s.value"
                        :value="s.value"
                    >
                        {{ s.label }}
                    </option>
                </select>
            </div>
            <div>
                <label
                    for="f-from"
                    class="block text-label text-ink-700 uppercase"
                    >Dari tanggal</label
                >
                <input
                    id="f-from"
                    v-model="from"
                    type="date"
                    class="mt-1.5 h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none"
                    @change="apply"
                />
            </div>
            <div>
                <label
                    for="f-to"
                    class="block text-label text-ink-700 uppercase"
                    >Sampai tanggal</label
                >
                <input
                    id="f-to"
                    v-model="to"
                    type="date"
                    class="mt-1.5 h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm text-ink-900 focus:border-brand-500 focus:outline-none"
                    @change="apply"
                />
            </div>
            <button
                v-if="hasFilter"
                type="button"
                class="inline-flex h-11 items-center rounded-md px-3 text-body-sm font-semibold text-brand-600 hover:bg-brand-50"
                @click="reset"
            >
                Reset
            </button>
        </div>

        <Deferred data="submissions">
            <template #fallback>
                <SkeletonList :rows="6" :columns="3" label="Memuat pengajuan" />
            </template>

            <template v-if="submissions">
                <!-- List -->
                <div
                    v-if="submissions.data.length"
                    class="overflow-hidden rounded-card border border-line-200 bg-white"
                >
                    <ul class="divide-y divide-line-200">
                        <li
                            v-for="item in submissions.data"
                            :key="item.ticket_no"
                        >
                            <Link
                                :href="`/submissions/${item.ticket_no}`"
                                class="flex flex-wrap items-center gap-4 px-4 py-4 transition-colors duration-150 hover:bg-surface-50 sm:px-5"
                            >
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="text-body font-medium text-ink-900"
                                    >
                                        {{ item.type }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-body-sm text-ink-500 tabular"
                                    >
                                        {{ item.ticket_no }} · Diperbarui
                                        {{ item.updated }}
                                    </p>
                                </div>
                                <StatusChip
                                    :label="item.status_label"
                                    :tone="item.tone"
                                    :icon="item.icon"
                                    size="sm"
                                />
                            </Link>
                        </li>
                    </ul>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada pengajuan"
                    message="Pengajuan surat Anda akan muncul di sini. Mulai dari katalog layanan."
                    icon="files"
                >
                    <Link
                        href="/submissions/new"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                    >
                        Lihat katalog layanan
                    </Link>
                </EmptyState>

                <Pagination
                    :links="submissions.links"
                    :from="submissions.from"
                    :to="submissions.to"
                    :total="submissions.total"
                />
            </template>
        </Deferred>
    </div>
</template>
