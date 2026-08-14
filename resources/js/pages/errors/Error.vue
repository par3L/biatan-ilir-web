<script setup lang="ts">
/**
 * every error the portal can show a visitor, in one page.
 *
 * one component rather than a file per status: the layout is identical each
 * time and only the words change, so separate pages would be five copies of the
 * same markup drifting apart. the status is the single input.
 *
 * the copy follows one rule — say what happened, then say what to do next.
 * "403 Forbidden" tells a villager nothing; "halaman ini hanya untuk petugas
 * kampung" tells them they are not stuck, they are simply in the wrong place.
 * every status therefore ships at least one action that leads somewhere real.
 */
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Clock,
    Compass,
    LockKeyhole,
    RefreshCw,
    ServerCrash,
    ShieldAlert,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Component } from 'vue';

type Action = { label: string; href: string; primary?: boolean };
type Copy = {
    icon: Component;
    title: string;
    /** shown above the title — short, so the page reads as a category. */
    eyebrow: string;
    body: string;
    actions: Action[];
};

const props = withDefaults(defineProps<{ status?: number }>(), { status: 500 });

const page = usePage();

/** signed in? it decides whether "kembali" means the dashboard or the portal. */
const signedIn = computed(() => Boolean(page.props.auth?.user));

const home = computed<Action>(() =>
    signedIn.value
        ? { label: 'Ke dasbor saya', href: '/dashboard', primary: true }
        : { label: 'Ke beranda', href: '/', primary: true },
);

/**
 * a real browser reload, not an inertia visit.
 *
 * an expired session or a throttled request needs a fresh csrf token and a
 * fresh cookie; an inertia visit would reuse the page state that just failed.
 */
function reload(): void {
    window.location.reload();
}

const copy = computed<Copy>(() => {
    switch (props.status) {
        case 403:
            return {
                icon: ShieldAlert,
                eyebrow: 'Akses ditolak',
                title: 'Halaman ini bukan untuk akun Anda',
                body: signedIn.value
                    ? 'Akun Anda tidak memiliki wewenang membuka halaman ini. Bila Anda merasa seharusnya bisa, hubungi kantor kampung agar peran akun Anda diperiksa.'
                    : 'Halaman ini hanya dapat dibuka setelah Anda masuk dengan akun yang berwenang.',
                actions: signedIn.value
                    ? [
                          home.value,
                          {
                              label: 'Hubungi kantor',
                              href: '/structure#kontak',
                          },
                      ]
                    : [
                          { label: 'Masuk', href: '/login', primary: true },
                          { label: 'Ke beranda', href: '/' },
                      ],
            };

        case 404:
            return {
                icon: Compass,
                eyebrow: 'Tidak ditemukan',
                title: 'Halaman yang Anda cari tidak ada',
                body: 'Alamatnya mungkin salah ketik, atau halaman itu sudah dipindahkan. Layanan surat, berita, dan profil kampung tetap dapat dibuka dari menu.',
                actions: [
                    home.value,
                    { label: 'Layanan e-surat', href: '/services' },
                    { label: 'Berita kampung', href: '/news' },
                ],
            };

        case 419:
            return {
                icon: Clock,
                eyebrow: 'Sesi berakhir',
                title: 'Sesi Anda sudah kedaluwarsa',
                body: 'Demi keamanan data pribadi, sesi ditutup otomatis setelah dibiarkan terlalu lama. Masuk kembali, lalu ulangi langkah terakhir Anda. Isian yang belum tersimpan perlu diisi ulang.',
                actions: [
                    { label: 'Masuk kembali', href: '/login', primary: true },
                    { label: 'Ke beranda', href: '/' },
                ],
            };

        case 429:
            return {
                icon: Clock,
                eyebrow: 'Terlalu sering',
                title: 'Terlalu banyak permintaan dalam waktu singkat',
                body: 'Sistem membatasi jumlah percobaan untuk melindungi data warga. Tunggu sekitar satu menit, lalu coba lagi.',
                actions: [home.value],
            };

        case 413:
            return {
                icon: ServerCrash,
                eyebrow: 'Berkas terlalu besar',
                title: 'Berkas yang diunggah melebihi batas',
                body: 'Perkecil ukuran berkas atau foto Anda, lalu unggah kembali. Foto dari kamera ponsel biasanya dapat diperkecil lewat aplikasi galeri.',
                actions: [home.value],
            };

        case 503:
            return {
                icon: Wrench,
                eyebrow: 'Pemeliharaan',
                title: 'Layanan sedang dalam perbaikan',
                body: 'Kami sedang melakukan pemeliharaan singkat. Silakan coba beberapa saat lagi. Pelayanan langsung di kantor kampung tetap berjalan seperti biasa.',
                actions: [{ label: 'Muat ulang', href: '/', primary: true }],
            };

        default:
            return {
                icon: ServerCrash,
                eyebrow: 'Gangguan sistem',
                title: 'Terjadi gangguan pada sistem',
                body: 'Kesalahan ini sudah tercatat dan akan diperiksa petugas. Silakan coba lagi beberapa saat lagi. Bila terus berulang, laporkan ke kantor kampung dengan menyebutkan waktu kejadian.',
                actions: [
                    home.value,
                    { label: 'Hubungi kantor', href: '/structure#kontak' },
                ],
            };
    }
});
</script>

<template>
    <Head :title="`${status} — ${copy.eyebrow}`" />

    <div
        class="mx-auto screen-section flex max-w-[720px] flex-col justify-center px-4 py-16 sm:px-6"
    >
        <span
            class="flex size-14 items-center justify-center rounded-card bg-brand-50 text-brand-700"
            aria-hidden="true"
        >
            <component :is="copy.icon" :size="26" :stroke-width="1.5" />
        </span>

        <p class="mt-6 text-label text-brand-600 uppercase">
            <!-- the number is present for anyone reporting the fault to the
                 office, but it is not the headline: it means nothing to most
                 people who will read this page. -->
            Kode {{ status }} · {{ copy.eyebrow }}
        </p>

        <h1 class="mt-2 text-h1 break-words text-ink-900">{{ copy.title }}</h1>

        <p class="mt-4 measure text-body break-words text-ink-500">
            {{ copy.body }}
        </p>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
            <Link
                v-for="action in copy.actions"
                :key="action.href"
                :href="action.href"
                class="inline-flex h-12 items-center justify-center rounded-md px-6 font-semibold transition-colors duration-150"
                :class="
                    action.primary
                        ? 'bg-brand-600 text-paper hover:bg-brand-700'
                        : 'border border-line-300 text-ink-700 hover:bg-surface-50'
                "
            >
                {{ action.label }}
            </Link>
        </div>

        <!-- 419 and 429 are both fixed by simply doing it again, so they get a
             reload that does not depend on inertia routing. -->
        <button
            v-if="status === 419 || status === 429 || status === 503"
            type="button"
            class="mt-4 inline-flex items-center gap-2 self-start py-1 text-body-sm font-semibold text-brand-700 hover:underline"
            @click="reload"
        >
            <RefreshCw :size="15" :stroke-width="1.5" aria-hidden="true" />
            Muat ulang halaman ini
        </button>

        <p v-if="status === 403" class="mt-8 text-body-sm text-ink-400">
            <LockKeyhole
                :size="14"
                :stroke-width="1.5"
                class="mr-1 inline"
                aria-hidden="true"
            />
            Pembatasan ini melindungi data pribadi warga dan tercatat pada log
            audit.
        </p>
    </div>
</template>
