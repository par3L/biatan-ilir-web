<script setup lang="ts">
/**
 * Queue table that collapses to stacked cards on mobile rather than scrolling
 * horizontally (design system §4 — tables).
 */
import { Link } from '@inertiajs/vue3';
import { Clock } from '@lucide/vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { QueueRow } from '@/types/sid';

defineProps<{
    rows: QueueRow[];
    baseLink: string;
}>();
</script>

<template>
    <div class="overflow-hidden rounded-card border border-line-200 bg-white">
        <!-- Desktop table -->
        <table class="hidden w-full border-collapse text-body-sm md:table">
            <thead>
                <tr class="border-b border-line-200 bg-surface-50 text-left">
                    <th
                        scope="col"
                        class="px-4 py-3 font-semibold text-ink-900"
                    >
                        Nomor tiket
                    </th>
                    <th
                        scope="col"
                        class="px-4 py-3 font-semibold text-ink-900"
                    >
                        Jenis surat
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
                        Diajukan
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
                    v-for="item in rows"
                    :key="item.ticket_no"
                    class="group cursor-pointer border-b border-line-200 last:border-0 hover:bg-surface-50"
                    @click="$inertia.visit(`${baseLink}/${item.ticket_no}`)"
                >
                    <td class="px-4 py-3.5">
                        <Link
                            :href="`${baseLink}/${item.ticket_no}`"
                            class="font-medium text-brand-700 tabular hover:underline"
                        >
                            {{ item.ticket_no }}
                        </Link>
                    </td>
                    <td class="px-4 py-3.5 text-ink-900">{{ item.type }}</td>
                    <td class="px-4 py-3.5 text-ink-700">
                        {{ item.applicant }}
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="flex items-center gap-1.5 text-ink-500">
                            {{ item.submitted ?? '—' }}
                            <span
                                v-if="item.overdue"
                                class="inline-flex items-center gap-1 rounded-full bg-state-reject-bg px-2 py-0.5 text-xs font-semibold text-state-reject-fg"
                            >
                                <Clock
                                    :size="12"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                Lewat SLA
                            </span>
                        </span>
                    </td>
                    <td class="px-4 py-3.5">
                        <StatusChip
                            :label="item.status_label"
                            :tone="item.tone"
                            :icon="item.icon"
                            size="sm"
                        />
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Mobile cards -->
        <ul class="divide-y divide-line-200 md:hidden">
            <li v-for="item in rows" :key="item.ticket_no">
                <Link
                    :href="`${baseLink}/${item.ticket_no}`"
                    class="block px-4 py-4 hover:bg-surface-50"
                >
                    <div class="flex items-center justify-between gap-3">
                        <span
                            class="text-body-sm font-medium text-brand-700 tabular"
                            >{{ item.ticket_no }}</span
                        >
                        <StatusChip
                            :label="item.status_label"
                            :tone="item.tone"
                            :icon="item.icon"
                            size="sm"
                        />
                    </div>
                    <p class="mt-1.5 text-body font-medium text-ink-900">
                        {{ item.type }}
                    </p>
                    <p class="mt-0.5 text-body-sm text-ink-500">
                        {{ item.applicant }} · {{ item.submitted ?? '—' }}
                        <span
                            v-if="item.overdue"
                            class="font-semibold text-state-reject-fg"
                        >
                            · Lewat SLA</span
                        >
                    </p>
                </Link>
            </li>
        </ul>
    </div>
</template>
