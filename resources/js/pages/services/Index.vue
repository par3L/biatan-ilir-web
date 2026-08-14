<script setup lang="ts">
/**
 * the public catalogue of letter services.
 *
 * it exists so a resident can see what a letter needs *before* signing in —
 * requirements, estimated days, and cost. the catalogue is data, not code: adding
 * a service is an entry in /publikasi/letter-types.
 */
import { Head, Link } from '@inertiajs/vue3';
import { FileCheck, Info } from '@lucide/vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import ServiceCard from '@/components/sid/ServiceCard.vue';
import type { Service } from '@/types/sid';

defineProps<{ services: Service[] }>();
</script>

<template>
    <Head title="Katalog Layanan E-Surat" />

    <PageHeading
        title="Katalog layanan e-surat"
        description="Semua layanan e-surat yang dapat diajukan warga Kampung Biatan Ilir. Setiap layanan menampilkan persyaratan, perkiraan waktu, dan biaya."
        :breadcrumbs="[{ label: 'Layanan E-Surat' }]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div
            class="mb-8 flex items-start gap-3 rounded-card border border-brand-200 bg-brand-50 p-4 sm:p-5"
        >
            <Info
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-brand-600"
                aria-hidden="true"
            />
            <div class="text-body-sm text-ink-700">
                <p class="font-semibold text-ink-900">Cara mengajukan</p>
                <p class="mt-1">
                    Masuk atau daftar sebagai warga, pilih layanan, isi
                    formulir, lalu unggah foto atau PDF berkas persyaratan. Anda
                    dapat memantau proses lewat halaman
                    <strong>Pengajuan saya</strong>. Seluruh layanan tidak
                    dipungut biaya.
                </p>
            </div>
        </div>

        <div v-reveal.stagger class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <ServiceCard
                v-for="item in services"
                :key="item.slug"
                :href="`/services/${item.slug}`"
                :name="item.name"
                :description="item.description"
                :icon="item.icon"
                :estimated-days="item.estimated_days"
                :fee="item.fee"
            />
        </div>

        <div
            class="mt-10 flex items-center gap-3 rounded-card border border-line-200 bg-surface-50 p-5 text-body-sm text-ink-500"
        >
            <FileCheck
                :size="20"
                :stroke-width="1.5"
                class="shrink-0 text-brand-600"
                aria-hidden="true"
            />
            Belum menemukan layanan yang Anda butuhkan? Hubungi kantor kampung
            melalui halaman
            <Link
                href="/structure#kontak"
                class="font-semibold text-brand-600 hover:underline"
                >kontak</Link
            >.
        </div>
    </div>
</template>
