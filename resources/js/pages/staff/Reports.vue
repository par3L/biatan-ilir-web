<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Tone } from '@/types/sid';

const props = defineProps<{
    period: { from: string; to: string; label: string };
    summary: { label: string; value: string; unit: string }[];
    byType: {
        type: string;
        total: number;
        issued: number;
        rejected: number;
    }[];
    byStatus: { label: string; tone: Tone; icon: string; total: number }[];
    byMonth: { month: string; total: number }[];
}>();

const from = ref(props.period.from);
const to = ref(props.period.to);

function apply(): void {
    router.get(
        '/staff/reports',
        { from: from.value, to: to.value },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}

const peakMonth = Math.max(1, ...props.byMonth.map((b) => b.total));
const peakType = Math.max(1, ...props.byType.map((t) => t.total));
</script>

<template>
    <Head title="Laporan Layanan" />

    <div class="space-y-6">
        <DashboardHeader
            title="Laporan layanan"
            :description="`Periode ${period.label}`"
        >
            <template #actions>
                <!-- a date input renders the browser's own dd/mm/yyyy field and
                     will not go below ~175px, so two of them plus the dash need
                     more than a phone has. they share a full-width row here and
                     sit inline from sm up. -->
                <div class="flex w-full items-end gap-2 sm:w-auto">
                    <input
                        v-model="from"
                        type="date"
                        aria-label="Dari tanggal"
                        class="h-11 w-full min-w-0 rounded-md border border-line-300 bg-white px-2 text-body-sm focus:border-brand-500 focus:outline-none sm:w-auto sm:px-3"
                        @change="apply"
                    />
                    <span class="pb-2.5 text-ink-400">–</span>
                    <input
                        v-model="to"
                        type="date"
                        aria-label="Sampai tanggal"
                        class="h-11 w-full min-w-0 rounded-md border border-line-300 bg-white px-2 text-body-sm focus:border-brand-500 focus:outline-none sm:w-auto sm:px-3"
                        @change="apply"
                    />
                </div>
            </template>
        </DashboardHeader>

        <!-- Headline figures -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article
                v-for="item in summary"
                :key="item.label"
                class="rounded-card border border-line-200 bg-white p-5"
            >
                <p class="text-label text-ink-500 uppercase">
                    {{ item.label }}
                </p>
                <p class="mt-2 flex items-baseline gap-1.5">
                    <span
                        class="font-heading text-[2rem] leading-none font-bold text-brand-900 tabular"
                        >{{ item.value }}</span
                    >
                    <span class="text-body-sm text-ink-500">{{
                        item.unit
                    }}</span>
                </p>
            </article>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Per type -->
            <section class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Jumlah per jenis surat</h2>
                <ul class="mt-5 space-y-4">
                    <li v-for="t in byType" :key="t.type">
                        <div
                            class="flex items-center justify-between text-body-sm"
                        >
                            <span class="text-ink-900">{{ t.type }}</span>
                            <span class="font-semibold text-ink-900 tabular">{{
                                t.total
                            }}</span>
                        </div>
                        <div
                            class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-100"
                        >
                            <div
                                class="h-full rounded-full bg-brand-500"
                                :style="{
                                    width: `${(t.total / peakType) * 100}%`,
                                }"
                            />
                        </div>
                        <p class="mt-1 text-xs text-ink-500">
                            {{ t.issued }} terbit · {{ t.rejected }} ditolak
                        </p>
                    </li>
                </ul>
                <p v-if="!byType.length" class="text-body-sm text-ink-500">
                    Belum ada data pada periode ini.
                </p>
            </section>

            <!-- Per month -->
            <section class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Tren pengajuan per bulan</h2>
                <div class="mt-6 flex h-48 items-end gap-2">
                    <div
                        v-for="b in byMonth"
                        :key="b.month"
                        class="flex flex-1 flex-col items-center gap-2"
                    >
                        <div class="flex w-full flex-1 items-end">
                            <div
                                class="w-full rounded-t bg-brand-500"
                                :style="{
                                    height: `${(b.total / peakMonth) * 100}%`,
                                }"
                                :title="`${b.total} pengajuan`"
                            />
                        </div>
                        <span
                            class="text-xs font-semibold text-ink-700 tabular"
                            >{{ b.total }}</span
                        >
                        <span class="text-xs text-ink-400">{{ b.month }}</span>
                    </div>
                </div>
                <p v-if="!byMonth.length" class="text-body-sm text-ink-500">
                    Belum ada data pada periode ini.
                </p>
            </section>
        </div>

        <!-- Per status -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <h2 class="text-h4 text-ink-900">Sebaran status pengajuan</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                <div
                    v-for="s in byStatus"
                    :key="s.label"
                    class="flex items-center gap-2 rounded-md border border-line-200 px-3 py-2"
                >
                    <StatusChip
                        :label="s.label"
                        :tone="s.tone"
                        :icon="s.icon"
                        size="sm"
                    />
                    <span class="font-semibold text-ink-900 tabular">{{
                        s.total
                    }}</span>
                </div>
            </div>
        </section>
    </div>
</template>
