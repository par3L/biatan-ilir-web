<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheckBig, CircleX, ShieldAlert } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    result: {
        letter_no: string;
        type: string;
        on_behalf_of: string;
        issued_date: string;
        valid_until: string | null;
        signer: string;
        valid: boolean;
        status: string;
        hash: string;
    } | null;
}>();

const valid = computed(() => props.result !== null && props.result.valid);
</script>

<template>
    <Head title="Hasil Verifikasi Surat" />

    <div
        class="mx-auto screen-section max-w-[720px] px-4 py-12 sm:px-6 md:py-16"
    >
        <!-- Not found -->
        <div
            v-if="!result"
            class="rounded-card border border-state-reject-fg/20 bg-white p-8 text-center"
        >
            <span
                class="mx-auto flex size-14 items-center justify-center rounded-full bg-state-reject-bg text-state-reject-fg"
            >
                <ShieldAlert
                    :size="28"
                    :stroke-width="1.5"
                    aria-hidden="true"
                />
            </span>
            <h1 class="mt-5 text-h2 text-ink-900">Surat tidak ditemukan</h1>
            <p class="mx-auto mt-3 measure text-body text-ink-500">
                Kode verifikasi tidak dikenali. Pastikan Anda memasukkan kode
                dengan benar, atau surat tersebut mungkin bukan surat resmi
                Kampung Biatan Ilir.
            </p>
            <Link
                href="/verify"
                class="mt-6 inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-brand-700 hover:bg-brand-50"
            >
                Coba kode lain
            </Link>
        </div>

        <!-- Found -->
        <div
            v-else
            class="overflow-hidden rounded-card border border-line-200 bg-white"
        >
            <div
                class="flex items-center gap-4 px-6 py-6"
                :class="valid ? 'bg-state-valid-bg' : 'bg-state-reject-bg'"
            >
                <span
                    class="flex size-14 shrink-0 items-center justify-center rounded-full bg-white"
                    :class="
                        valid ? 'text-state-valid-fg' : 'text-state-reject-fg'
                    "
                >
                    <CircleCheckBig
                        v-if="valid"
                        :size="30"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    <CircleX
                        v-else
                        :size="30"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                </span>
                <div>
                    <p
                        class="text-label uppercase"
                        :class="
                            valid
                                ? 'text-state-valid-fg'
                                : 'text-state-reject-fg'
                        "
                    >
                        Status: {{ result.status }}
                    </p>
                    <h1 class="mt-1 text-h3 text-ink-900">
                        {{
                            valid
                                ? 'Surat ini terverifikasi asli'
                                : 'Surat ini tidak berlaku'
                        }}
                    </h1>
                </div>
            </div>

            <dl class="divide-y divide-line-200 px-6 py-2">
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">Nomor surat</dt>
                    <dd class="text-body font-semibold text-ink-900 tabular">
                        {{ result.letter_no }}
                    </dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">Jenis surat</dt>
                    <dd class="text-body text-ink-900">{{ result.type }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">Atas nama</dt>
                    <dd class="text-body text-ink-900">
                        {{ result.on_behalf_of }}
                    </dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">Tanggal terbit</dt>
                    <dd class="text-body text-ink-900">
                        {{ result.issued_date }}
                    </dd>
                </div>
                <div
                    v-if="result.valid_until"
                    class="flex flex-wrap justify-between gap-2 py-3.5"
                >
                    <dt class="text-body-sm text-ink-500">Berlaku sampai</dt>
                    <dd class="text-body text-ink-900">
                        {{ result.valid_until }}
                    </dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">
                        Ditandatangani oleh
                    </dt>
                    <dd class="text-body text-ink-900">{{ result.signer }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-3.5">
                    <dt class="text-body-sm text-ink-500">Sidik dokumen</dt>
                    <dd class="text-body-sm text-ink-500 tabular">
                        {{ result.hash }}…
                    </dd>
                </div>
            </dl>

            <div
                class="border-t border-line-200 bg-surface-50 px-6 py-4 text-body-sm text-ink-500"
            >
                Demi pelindungan data pribadi, halaman ini hanya menampilkan
                sebagian nama pemilik surat.
            </div>
        </div>

        <div class="mt-6 text-center">
            <Link
                href="/verify"
                class="text-body-sm font-semibold text-brand-600 hover:underline"
            >
                Verifikasi surat lain
            </Link>
        </div>
    </div>
</template>
