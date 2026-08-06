<script setup lang="ts">
/**
 * the printable letter (srs f-04.9).
 *
 * rendered with no application chrome so print reproduces an official document:
 * kop surat, body, signature block and the verification qr. the citizen prints
 * or saves as pdf from the browser.
 */
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';
import type { VillageIdentity } from '@/types/sid';

defineProps<{
    letter: {
        letter_no: string;
        type: string;
        body: string;
        issued_date: string;
        valid_until: string | null;
        signer_name: string;
        signer_position: string;
        hash: string;
        valid: boolean;
        verification_url: string;
        qr: string;
    };
    village: VillageIdentity;
}>();

function print(): void {
    window.print();
}
</script>

<template>
    <Head :title="`Surat ${letter.letter_no}`" />

    <div class="min-h-screen bg-surface-100 py-8">
        <!-- Toolbar (hidden on print) -->
        <div
            class="no-print mx-auto mb-6 flex max-w-[794px] items-center justify-between px-4"
        >
            <button
                type="button"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-700 hover:underline"
                onclick="history.back()"
            >
                <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
                Kembali
            </button>
            <button
                type="button"
                class="inline-flex h-11 items-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                @click="print"
            >
                <Printer :size="18" :stroke-width="1.5" aria-hidden="true" />
                Cetak / Simpan PDF
            </button>
        </div>

        <!-- Sheet -->
        <div
            class="print-sheet mx-auto max-w-[794px] bg-white px-[64px] py-[56px] text-[15px] leading-relaxed text-black shadow-md"
        >
            <!-- Kop surat -->
            <header
                class="flex items-center gap-5 border-b-[3px] border-black pb-4"
            >
                <div
                    class="flex size-20 shrink-0 items-center justify-center rounded-full bg-brand-900 font-heading text-h3 font-extrabold text-white"
                    aria-hidden="true"
                >
                    BI
                </div>
                <div class="flex-1 text-center">
                    <p class="text-[15px] font-semibold uppercase">
                        Pemerintah Kabupaten {{ village.regency }}
                    </p>
                    <p class="text-[15px] font-semibold uppercase">
                        Kecamatan {{ village.district }}
                    </p>
                    <p
                        class="font-heading text-[26px] font-extrabold uppercase"
                    >
                        Kampung {{ village.village_name }}
                    </p>
                    <p class="mt-1 text-[12px]">{{ village.office_address }}</p>
                    <p class="text-[12px]">
                        Telepon {{ village.phone }} · {{ village.email }}
                    </p>
                </div>
            </header>

            <!-- Title -->
            <div class="mt-6 text-center">
                <h1
                    class="font-heading text-[17px] font-bold uppercase underline underline-offset-4"
                >
                    {{ letter.type }}
                </h1>
                <p class="mt-1 text-[14px] tabular">
                    Nomor: {{ letter.letter_no }}
                </p>
            </div>

            <!-- Body -->
            <div class="mt-6 space-y-3 text-justify whitespace-pre-line">
                {{ letter.body }}
            </div>

            <!-- Signature block -->
            <div class="mt-10 flex justify-end">
                <div class="w-[280px] text-center text-[14px]">
                    <p>{{ village.village_name }}, {{ letter.issued_date }}</p>
                    <p>{{ letter.signer_position }}</p>

                    <!-- Drawn signature + QR (v1.0: TTE tergambar + QR) -->
                    <div class="mt-2 flex justify-center" v-html="letter.qr" />

                    <p class="mt-2 font-semibold underline underline-offset-2">
                        {{ letter.signer_name }}
                    </p>
                </div>
            </div>

            <!-- Verification footer -->
            <footer
                class="mt-10 border-t border-black/20 pt-3 text-[11px] text-black/70"
            >
                <p>
                    Dokumen ini ditandatangani secara elektronik dan dilengkapi
                    kode QR. Pindai QR atau kunjungi
                    <span class="font-medium">{{
                        letter.verification_url
                    }}</span>
                    untuk memverifikasi keasliannya.
                </p>
                <p class="mt-1 tabular">Sidik dokumen: {{ letter.hash }}</p>
            </footer>
        </div>
    </div>
</template>
