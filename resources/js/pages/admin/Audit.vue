<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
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
    // deferred, so absent while the shell renders.
    log?: Paginated<LogRow>;
    actions: string[];
    entities: string[];
    filter: Record<string, string>;
    pageSizes: number[];
}>();

const openRow = ref<number | null>(null);

/**
 * re-query with one filter changed.
 *
 * the params are rebuilt from `filter` alone, which never carries `page` — so
 * changing a filter always lands on page 1 of the narrowed trail rather than on
 * page 3 of a result that may no longer have one.
 */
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
            <!-- reading an audit trail means scanning, so how much of it fits on
                 one screen is the operator's call rather than ours. the server
                 clamps the value to this same list. -->
            <select
                :value="filter.per_page ?? String(pageSizes[0])"
                aria-label="Baris per halaman"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({
                        per_page: ($event.target as HTMLSelectElement).value,
                    })
                "
            >
                <option v-for="size in pageSizes" :key="size" :value="size">
                    {{ size }} baris
                </option>
            </select>
        </div>

        <Deferred data="log">
            <template #fallback>
                <SkeletonList
                    :rows="10"
                    :columns="4"
                    label="Memuat log audit"
                />
            </template>

            <template v-if="log">
                <div
                    v-if="log.data.length"
                    class="overflow-hidden rounded-card border border-line-200 bg-white"
                >
                    <!-- a table from md up, a stacked list below it. four
                         columns inside 390px gave the timestamp so little room
                         that "12 Agustus 2026, 11:00:43" broke over four lines
                         and every row stood ~226px tall; the same list on a
                         phone is the pattern the resident register already
                         uses. the inner scroller stays for the md–lg range,
                         where the timestamp column is nowrap and the outer
                         overflow-hidden (there to clip the rounded corners)
                         would otherwise cut entries off unreachably. -->
                    <div class="hidden overflow-x-auto md:block">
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
                                            openRow =
                                                openRow === row.id
                                                    ? null
                                                    : row.id
                                        "
                                    >
                                        <!-- nowrap only from sm up: on a phone it set a
                                         floor on the table width that nothing else
                                         could shrink past. -->
                                        <td
                                            class="px-4 py-3 text-ink-500 tabular sm:whitespace-nowrap"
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
                                        <td
                                            class="hidden px-4 py-3 sm:table-cell"
                                        >
                                            <code
                                                class="rounded bg-surface-100 px-1.5 py-0.5 text-xs text-ink-700"
                                                >{{ row.action }}</code
                                            >
                                        </td>
                                        <!-- break-words: a description carries a
                                             free-text reason an operator typed,
                                             and one long unbroken run would set
                                             a floor the table cannot shrink
                                             under on a phone. -->
                                        <td
                                            class="px-4 py-3 break-words text-ink-700"
                                        >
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
                                                    <dt
                                                        class="inline text-ink-500"
                                                    >
                                                        Entitas:
                                                    </dt>
                                                    <dd
                                                        class="inline text-ink-900"
                                                    >
                                                        {{ row.entity ?? '—' }}
                                                        {{
                                                            row.entity_id
                                                                ? `#${row.entity_id}`
                                                                : ''
                                                        }}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt
                                                        class="inline text-ink-500"
                                                    >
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

                    <!-- the phone view of the same rows. the description leads
                         because it is the line an auditor scans for; the time,
                         actor and action follow as one wrapped meta line, and
                         the old/new values open on tap exactly as the table
                         row does. -->
                    <ul class="divide-y divide-line-200 md:hidden">
                        <li v-for="row in log.data" :key="row.id">
                            <button
                                type="button"
                                class="w-full px-4 py-3.5 text-left hover:bg-surface-50"
                                :aria-expanded="openRow === row.id"
                                @click="
                                    openRow = openRow === row.id ? null : row.id
                                "
                            >
                                <p
                                    class="text-body-sm break-words text-ink-900"
                                >
                                    {{ row.description ?? '—' }}
                                </p>
                                <p
                                    class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-ink-500"
                                >
                                    <span class="tabular">{{ row.time }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span class="break-words">{{
                                        row.actor
                                    }}</span>
                                </p>
                                <code
                                    class="mt-1.5 inline-block rounded bg-surface-100 px-1.5 py-0.5 text-xs break-all text-ink-700"
                                    >{{ row.action }}</code
                                >
                            </button>

                            <dl
                                v-if="openRow === row.id"
                                class="space-y-1 border-t border-line-200 bg-surface-50 px-4 py-3 text-xs"
                            >
                                <div>
                                    <dt class="inline text-ink-500">
                                        Entitas:
                                    </dt>
                                    <dd class="inline break-words text-ink-900">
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
                                        class="inline break-all text-ink-900 tabular"
                                    >
                                        {{ row.ip ?? '—' }}
                                    </dd>
                                </div>
                                <div v-if="row.old_values">
                                    <dt class="text-ink-500">Nilai lama:</dt>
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
                                <div v-if="row.new_values">
                                    <dt class="text-ink-500">Nilai baru:</dt>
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
                        </li>
                    </ul>
                </div>

                <EmptyState
                    v-else
                    title="Belum ada catatan audit"
                    icon="file-text"
                />

                <Pagination
                    :links="log.links"
                    :from="log.from"
                    :to="log.to"
                    :total="log.total"
                />
            </template>
        </Deferred>
    </div>
</template>
