<script setup lang="ts">
/**
 * public verification of an issued letter.
 *
 * anybody may check a letter, with no account: that is the point of printing a qr
 * code on it. the form takes the token under the qr for people who cannot scan.
 */
import { Head, router } from '@inertiajs/vue3';
import { QrCode, ShieldCheck } from '@lucide/vue';
import { ref } from 'vue';
import PageHeading from '@/components/sid/PageHeading.vue';

const token = ref('');

function verify(): void {
    const clean = token.value.trim();

    if (clean) {
        router.get(`/verify/${encodeURIComponent(clean)}`);
    }
}
</script>

<template>
    <Head title="Verifikasi Keaslian Surat" />

    <PageHeading
        title="Verifikasi keaslian surat"
        description="Pastikan surat yang Anda terima benar-benar diterbitkan oleh Kampung Biatan Ilir dan masih berlaku."
        :breadcrumbs="[{ label: 'Verifikasi surat' }]"
    />

    <div
        class="mx-auto screen-section max-w-[720px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="rounded-card border border-line-200 bg-white p-6 sm:p-8">
            <span
                class="flex size-12 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
            >
                <QrCode :size="24" :stroke-width="1.5" aria-hidden="true" />
            </span>

            <h2 class="mt-4 text-h3 text-ink-900">Masukkan kode verifikasi</h2>
            <p class="mt-2 text-body text-ink-500">
                Pindai kode QR pada surat menggunakan kamera ponsel, atau
                masukkan kode yang tertera di bawah QR pada kolom berikut.
            </p>

            <form class="mt-6" @submit.prevent="verify">
                <label
                    for="token"
                    class="block text-label text-ink-700 uppercase"
                    >Kode verifikasi</label
                >
                <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                    <!-- `sm:flex-1`, not `flex-1`. below sm this row is a
                         *column*, and in a column `flex: 1 1 0%` puts the
                         flex-basis on the height — which beat `h-12` and left
                         the field 23px tall on a phone, roughly half a thumb.
                         it only needs to share the row from sm up, where the
                         button sits beside it. -->
                    <input
                        id="token"
                        v-model="token"
                        type="text"
                        required
                        placeholder="Contoh: 2Fiel8KbUEHV…"
                        class="h-12 rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none sm:flex-1"
                    />
                    <button
                        type="submit"
                        class="inline-flex h-12 items-center justify-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700"
                    >
                        Verifikasi
                    </button>
                </div>
            </form>
        </div>

        <div
            class="mt-6 flex items-start gap-3 rounded-card border border-line-200 bg-surface-50 p-5"
        >
            <ShieldCheck
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-brand-600"
                aria-hidden="true"
            />
            <p class="text-body-sm text-ink-500">
                Halaman ini hanya menampilkan status keaslian surat dan tidak
                menampilkan data pribadi lengkap pemilik surat, sesuai prinsip
                pelindungan data pribadi.
            </p>
        </div>
    </div>
</template>
