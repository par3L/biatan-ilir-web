<script setup lang="ts">
/**
 * pick a letter to request — the dashboard's own copy of the service catalogue.
 *
 * this page exists so that pressing "Ajukan surat" keeps a resident inside the
 * dashboard. the public catalogue at /services renders in the portal shell, and
 * sending a signed-in resident there dropped them out of their own workspace
 * mid-task: sidebar gone, request history gone, and no obvious way back.
 *
 * `ServiceCard` is shared with the public page rather than reimplemented, so
 * the compact list-row layout it uses on a phone applies here too.
 */
import { Head, Link } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import ServiceCard from '@/components/sid/ServiceCard.vue';

type Service = {
    slug: string;
    name: string;
    description: string;
    estimated_days: number;
    fee: string;
    icon: string;
    requirement_count: number;
};

defineProps<{
    services: Service[];
    accountActive: boolean;
}>();
</script>

<template>
    <Head title="Ajukan Surat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Ajukan surat"
            description="Pilih jenis surat yang ingin Anda ajukan. Setiap layanan mencantumkan berkas yang perlu disiapkan dan perkiraan waktu prosesnya."
        />

        <!-- br-05: a pending account may prepare a draft but not send it.
             saying so before the form is opened saves the resident filling one
             in only to be refused at the last step. -->
        <div
            v-if="!accountActive"
            class="flex gap-3 rounded-card border border-brand-200 bg-brand-50 p-4"
        >
            <Info
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-brand-700"
                aria-hidden="true"
            />
            <div class="min-w-0">
                <p class="text-body-sm font-semibold text-ink-900">
                    Akun Anda belum diverifikasi petugas
                </p>
                <p class="mt-1 text-body-sm break-words text-ink-700">
                    Anda tetap dapat menyiapkan draf surat, tetapi pengiriman ke
                    kantor kampung baru terbuka setelah data Anda dicocokkan
                    dengan data kependudukan.
                </p>
            </div>
        </div>

        <div v-if="services.length" class="grid gap-4 sm:grid-cols-2">
            <ServiceCard
                v-for="service in services"
                :key="service.slug"
                :href="`/submissions/new/${service.slug}`"
                :name="service.name"
                :description="service.description"
                :icon="service.icon"
                :estimated-days="service.estimated_days"
                :fee="service.fee"
            />
        </div>

        <EmptyState
            v-else
            title="Belum ada layanan surat yang aktif"
            message="Hubungi kantor kampung untuk menanyakan layanan yang tersedia."
            icon="file-text"
        />

        <!-- the public catalogue carries the legal basis and the responsible
             office, which this compact list leaves out. linking to it is the
             one place leaving the dashboard is the right answer, so it is a
             quiet secondary link rather than the main action. -->
        <p class="text-body-sm text-ink-500">
            Ingin membaca dasar hukum dan rincian tiap layanan?
            <Link
                href="/services"
                class="font-semibold text-brand-700 hover:underline"
            >
                Buka katalog lengkap
            </Link>
        </p>
    </div>
</template>
