<script setup lang="ts">
/**
 * the signing queue for an official.
 *
 * it shows only the requests routed to the office this account holds — a
 * sekretaris kampung never sees what is waiting for the kepala kampung, and the
 * server enforces that separately.
 */
import { Deferred, Head } from '@inertiajs/vue3';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StaffTable from '@/components/sid/StaffTable.vue';
import type { Paginated, QueueRow } from '@/types/sid';

// optional: `queue` is deferred, so it is absent while the shell first renders.
defineProps<{ queue?: Paginated<QueueRow> }>();
</script>

<template>
    <Head title="Tanda Tangan Surat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Menunggu tanda tangan"
            description="Pengajuan yang berkasnya sudah diverifikasi operator dan siap Anda tandatangani."
        />

        <Deferred data="queue">
            <template #fallback>
                <SkeletonList
                    :rows="6"
                    :columns="4"
                    label="Memuat daftar surat"
                />
            </template>

            <template v-if="queue">
                <StaffTable
                    v-if="queue.data.length"
                    :rows="queue.data"
                    base-link="/validation"
                />

                <EmptyState
                    v-else
                    title="Tidak ada surat menunggu tanda tangan"
                    message="Semua pengajuan yang diteruskan operator sudah Anda proses."
                    icon="pen-line"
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
