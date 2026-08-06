<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import type { Paginated } from '@/types/sid';

type LogRow = {
    id: number;
    time: string | null;
    actor: string;
    role: string | null;
    action: string;
    entity: string | null;
    entity_id: number | null;
    description: string | null;
    ip: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
};

const props = defineProps<{
    log: Paginated<LogRow>;
    actions: string[];
    entities: string[];
    filter: Record<string, string>;
}>();

const openRow = ref<number | null>(null);

function apply(patch: Record<string, string>): void {
    router.get(
        '/admin/audit',
        { ...props.filter, ...patch },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head title="Log Audit" />

    <div class="space-y-6">
        <DashboardHeader
            title="Log audit"
            description="Jejak seluruh perubahan data pribadi dan status pengajuan. Bersifat hanya-baca dan tidak dapat diubah."
        />

        <div class="flex flex-wrap items-end gap-3">
            <select
                :value="filter.action ?? ''"
                aria-label="Filter aksi"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({
                        action: ($event.target as HTMLSelectElement).value,
                    })
                "
            >
                <option value="">Semua aksi</option>
                <option v-for="a in actions" :key="a" :value="a">
                    {{ a }}
                </option>
            </select>
            <select
                :value="filter.entity ?? ''"
                aria-label="Filter entitas"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({
                        entity: ($event.target as HTMLSelectElement).value,
                    })
                "
            >
                <option value="">Semua entitas</option>
                <option v-for="e in entities" :key="e" :value="e">
                    {{ e }}
                </option>
            </select>
            <input
                :value="filter.from ?? ''"
                type="date"
                aria-label="Dari tanggal"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({ from: ($event.target as HTMLInputElement).value })
                "
            />
            <input
                :value="filter.to ?? ''"
                type="date"
                aria-label="Sampai tanggal"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({ to: ($event.target as HTMLInputElement).value })
                "
            />
        </div>

        <div
            v-if="log.data.length"
            class="overflow-hidden rounded-card border border-line-200 bg-white"
        >
            <!-- inner scroller: the timestamp column is nowrap, so on a narrow
                 screen the table cannot shrink and the outer overflow-hidden
                 (which is there to clip the rounded corners) would silently cut
                 the audit entries off with no way to reach them. -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-body-sm">
                    <thead>
                        <tr
                            class="border-b border-line-200 bg-surface-50 text-left"
                        >
                            <th
                                scope="col"
                                class="px-4 py-3 font-semibold text-ink-900"
                            >
                                Waktu
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-3 font-semibold text-ink-900"
                            >
                                Aktor
                            </th>
                            <th
                                scope="col"
                                class="hidden px-4 py-3 font-semibold text-ink-900 sm:table-cell"
                            >
                                Aksi
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-3 font-semibold text-ink-900"
                            >
                                Keterangan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="row in log.data" :key="row.id">
                            <tr
                                class="cursor-pointer border-b border-line-200 last:border-0 hover:bg-surface-50"
                                @click="
                                    openRow = openRow === row.id ? null : row.id
                                "
                            >
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-ink-500 tabular"
                                >
                                    {{ row.time }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ink-900">
                                        {{ row.actor }}
                                    </p>
                                    <p class="text-xs text-ink-500">
                                        {{ row.role ?? '—' }}
                                    </p>
                                </td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <code
                                        class="rounded bg-surface-100 px-1.5 py-0.5 text-xs text-ink-700"
                                        >{{ row.action }}</code
                                    >
                                </td>
                                <td class="px-4 py-3 text-ink-700">
                                    {{ row.description ?? '—' }}
                                </td>
                            </tr>
                            <tr
                                v-if="openRow === row.id"
                                class="border-b border-line-200 bg-surface-50"
                            >
                                <td colspan="4" class="px-4 py-3">
                                    <dl
                                        class="grid gap-x-6 gap-y-1 text-xs sm:grid-cols-2"
                                    >
                                        <div>
                                            <dt class="inline text-ink-500">
                                                Entitas:
                                            </dt>
                                            <dd class="inline text-ink-900">
                                                {{ row.entity ?? '—' }}
                                                {{
                                                    row.entity_id
                                                        ? `#${row.entity_id}`
                                                        : ''
                                                }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="inline text-ink-500">
                                                Alamat IP:
                                            </dt>
                                            <dd
                                                class="inline text-ink-900 tabular"
                                            >
                                                {{ row.ip ?? '—' }}
                                            </dd>
                                        </div>
                                        <div
                                            v-if="row.old_values"
                                            class="sm:col-span-2"
                                        >
                                            <dt class="text-ink-500">
                                                Nilai lama:
                                            </dt>
                                            <dd class="mt-0.5">
                                                <pre
                                                    class="overflow-x-auto rounded bg-white p-2 text-ink-700"
                                                    >{{
                                                        JSON.stringify(
                                                            row.old_values,
                                                            null,
                                                            2,
                                                        )
                                                    }}</pre>
                                            </dd>
                                        </div>
                                        <div
                                            v-if="row.new_values"
                                            class="sm:col-span-2"
                                        >
                                            <dt class="text-ink-500">
                                                Nilai baru:
                                            </dt>
                                            <dd class="mt-0.5">
                                                <pre
                                                    class="overflow-x-auto rounded bg-white p-2 text-ink-700"
                                                    >{{
                                                        JSON.stringify(
                                                            row.new_values,
                                                            null,
                                                            2,
                                                        )
                                                    }}</pre>
                                            </dd>
                                        </div>
                                    </dl>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <EmptyState v-else title="Belum ada catatan audit" icon="file-text" />

        <Pagination
            :links="log.links"
            :from="log.from"
            :to="log.to"
            :total="log.total"
        />
    </div>
</template>
