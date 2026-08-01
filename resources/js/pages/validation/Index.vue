<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import StaffTable from '@/components/sid/StaffTable.vue';
import type { Paginated, QueueRow } from '@/types/sid';

defineProps<{ queue: Paginated<QueueRow> }>();
</script>

<template>
    <Head title="Tanda Tangan Surat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Menunggu tanda tangan"
            description="Pengajuan yang berkasnya sudah diverifikasi operator dan siap Anda tandatangani."
        />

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
            :links="queue.links"
            :from="queue.from"
            :to="queue.to"
            :total="queue.total"
        />
    </div>
</template>
