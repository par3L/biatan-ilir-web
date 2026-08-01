<script setup lang="ts">
/**
 * Public portal shell: sticky white header, content, dark teal footer.
 *
 * Layout is deliberately conventional — logo left, navigation right, footer
 * sitemap. Nobody should have to learn the interface (design system §1).
 */
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, Menu, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import BrandMark from '@/components/sid/BrandMark.vue';
import { Toaster } from '@/components/ui/sonner';
import { useSessionStore } from '@/stores/session';
import { useUiStore } from '@/stores/ui';

type Nav = {
    label: string;
    href: string;
    children?: { label: string; href: string }[];
};

const page = usePage();

// Identity comes from the session store (derived from the server-shared props);
// the drawers and dropdowns are client-only interface state.
const session = useSessionStore();
const ui = useUiStore();

const url = computed(() => page.url);

const navigation: Nav[] = [
    { label: 'Beranda', href: '/' },
    {
        label: 'Profil Desa',
        href: '/profile',
        children: [
            { label: 'Tentang & sejarah', href: '/profile' },
            { label: 'Letak & wilayah', href: '/location' },
            { label: 'Struktur & kontak', href: '/structure' },
        ],
    },
    {
        label: 'Potensi',
        href: '/products',
        children: [
            { label: 'Produk & keunikan', href: '/products' },
            { label: 'Destinasi wisata', href: '/tourism' },
        ],
    },
    { label: 'Layanan Surat', href: '/services' },
    { label: 'Berita', href: '/news' },
];

// Close the mobile drawer and any dropdown when the user navigates away.
watch(url, () => ui.closeAll());

function active(href: string): boolean {
    return href === '/' ? url.value === '/' : url.value.startsWith(href);
}

const currentYear = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-paper"
        >
            Lompat ke konten utama
        </a>

        <header
            class="sticky top-0 z-40 border-b border-line-200 bg-white/95 backdrop-blur"
        >
            <div
                class="mx-auto flex h-[72px] max-w-[1200px] items-center gap-4 px-4 sm:px-6"
            >
                <Link href="/" class="flex items-center gap-3">
                    <BrandMark :size="44" />
                    <span class="leading-tight">
                        <span
                            class="block font-heading text-body font-bold text-ink-900"
                        >
                            Desa
                            {{ session.village?.village_name ?? 'Biatan Ilir' }}
                        </span>
                        <span class="block text-xs text-ink-500">
                            Kec. {{ session.village?.district }} · Kab.
                            {{ session.village?.regency }}
                        </span>
                    </span>
                </Link>

                <!-- Desktop navigation -->
                <nav
                    class="ml-auto hidden items-center gap-1 lg:flex"
                    aria-label="Navigasi utama"
                >
                    <div
                        v-for="item in navigation"
                        :key="item.href"
                        class="relative"
                        @mouseenter="
                            item.children && ui.openPortalDropdown(item.href)
                        "
                        @mouseleave="ui.closePortalDropdown()"
                    >
                        <Link
                            :href="item.href"
                            class="inline-flex h-[72px] items-center gap-1 border-b-2 px-3 text-body-sm transition-colors duration-150"
                            :class="
                                active(item.href)
                                    ? 'border-brand-500 font-semibold text-brand-700'
                                    : 'border-transparent text-ink-700 hover:text-brand-700'
                            "
                        >
                            {{ item.label }}
                            <ChevronDown
                                v-if="item.children"
                                :size="15"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </Link>

                        <div
                            v-if="
                                item.children && ui.portalDropdown === item.href
                            "
                            class="absolute top-full left-0 w-60 rounded-card border border-line-200 bg-white p-1.5 shadow-md"
                        >
                            <Link
                                v-for="child in item.children"
                                :key="child.href"
                                :href="child.href"
                                class="block rounded-md px-3 py-2 text-body-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700"
                            >
                                {{ child.label }}
                            </Link>
                        </div>
                    </div>
                </nav>

                <div class="ml-auto flex items-center gap-2 lg:ml-3">
                    <Link
                        v-if="session.isAuthenticated"
                        href="/dashboard"
                        class="hidden h-11 items-center rounded-md bg-brand-600 px-4 text-body-sm font-semibold text-paper transition-colors duration-150 hover:bg-brand-700 sm:inline-flex"
                    >
                        {{ session.isStaff ? 'Dasbor petugas' : 'Dasbor saya' }}
                    </Link>

                    <template v-else>
                        <Link
                            href="/login"
                            class="hidden h-11 items-center rounded-md border border-line-300 px-4 text-body-sm font-semibold text-brand-700 transition-colors duration-150 hover:bg-brand-50 sm:inline-flex"
                        >
                            Masuk
                        </Link>
                        <Link
                            href="/register"
                            class="hidden h-11 items-center rounded-md bg-cta-600 px-4 text-body-sm font-semibold text-cta-ink transition-colors duration-150 hover:bg-cta-700 hover:text-paper sm:inline-flex"
                        >
                            Daftar
                        </Link>
                    </template>

                    <button
                        type="button"
                        class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-ink-700 lg:hidden"
                        :aria-expanded="ui.portalMenuOpen"
                        aria-controls="mobile-menu"
                        @click="ui.togglePortalMenu()"
                    >
                        <span class="sr-only">{{
                            ui.portalMenuOpen ? 'Tutup menu' : 'Buka menu'
                        }}</span>
                        <X
                            v-if="ui.portalMenuOpen"
                            :size="20"
                            :stroke-width="1.5"
                        />
                        <Menu v-else :size="20" :stroke-width="1.5" />
                    </button>
                </div>
            </div>

            <!-- Mobile navigation -->
            <nav
                v-if="ui.portalMenuOpen"
                id="mobile-menu"
                class="border-t border-line-200 bg-white px-4 py-3 lg:hidden"
                aria-label="Navigasi seluler"
            >
                <template v-for="item in navigation" :key="item.href">
                    <Link
                        :href="item.href"
                        class="block rounded-md px-3 py-2.5 text-body font-medium"
                        :class="
                            active(item.href)
                                ? 'bg-brand-50 text-brand-700'
                                : 'text-ink-700'
                        "
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        v-for="child in item.children ?? []"
                        :key="child.href"
                        :href="child.href"
                        class="block rounded-md py-2 pr-3 pl-7 text-body-sm text-ink-500"
                    >
                        {{ child.label }}
                    </Link>
                </template>

                <div class="mt-3 grid gap-2 border-t border-line-200 pt-3">
                    <Link
                        v-if="session.isAuthenticated"
                        href="/dashboard"
                        class="inline-flex h-11 items-center justify-center rounded-md bg-brand-600 px-4 font-semibold text-paper"
                    >
                        Buka dasbor
                    </Link>
                    <template v-else>
                        <Link
                            href="/login"
                            class="inline-flex h-11 items-center justify-center rounded-md border border-line-300 px-4 font-semibold text-brand-700"
                        >
                            Masuk
                        </Link>
                        <Link
                            href="/register"
                            class="inline-flex h-11 items-center justify-center rounded-md bg-cta-600 px-4 font-semibold text-cta-ink"
                        >
                            Daftar akun warga
                        </Link>
                    </template>
                </div>
            </nav>
        </header>

        <main id="main-content" class="flex-1">
            <slot />
        </main>

        <footer class="mt-24 bg-brand-900 text-paper">
            <div class="mx-auto max-w-[1200px] px-4 py-14 sm:px-6">
                <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="font-heading text-h4 text-paper">
                            Pemerintah Desa {{ session.village?.village_name }}
                        </p>
                        <p
                            class="mt-3 text-body-sm leading-relaxed text-brand-100"
                        >
                            {{ session.village?.office_address }}
                        </p>
                        <p class="mt-3 text-body-sm text-brand-100">
                            Telepon: {{ session.village?.phone }}<br />
                            Email: {{ session.village?.email }}
                        </p>
                    </div>

                    <div>
                        <p class="text-label text-brand-200 uppercase">
                            Jam pelayanan
                        </p>
                        <ul
                            class="mt-3 space-y-1.5 text-body-sm text-brand-100"
                        >
                            <li
                                v-for="slot in session.village?.service_hours ??
                                []"
                                :key="slot.day"
                            >
                                <span class="block text-paper">{{
                                    slot.day
                                }}</span>
                                <span>{{ slot.hours }}</span>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-label text-brand-200 uppercase">
                            Layanan
                        </p>
                        <ul class="mt-3 space-y-2 text-body-sm">
                            <li>
                                <Link
                                    href="/services"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Katalog layanan surat</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/submissions"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Riwayat pengajuan saya</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/verify"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Verifikasi keaslian surat</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/structure"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Hubungi kami</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-label text-brand-200 uppercase">
                            Transparansi
                        </p>
                        <ul class="mt-3 space-y-2 text-body-sm">
                            <li>
                                <Link
                                    href="/profile"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Profil & visi misi</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/structure"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Struktur pemerintahan</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/news"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                    >Berita & pengumuman</Link
                                >
                            </li>
                            <li>
                                <a
                                    href="#privacy-policy"
                                    class="text-brand-100 hover:text-paper hover:underline"
                                >
                                    Kebijakan privasi data
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div
                    class="mt-12 flex flex-col gap-3 border-t border-white/15 pt-6 text-body-sm text-brand-100 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p>
                        © {{ currentYear }} Pemerintah Desa
                        {{ session.village?.village_name }}. Seluruh hak cipta
                        dilindungi.
                    </p>
                    <p id="privacy-policy">
                        Data pribadi warga dilindungi sesuai UU No. 27 Tahun
                        2022 tentang Pelindungan Data Pribadi.
                    </p>
                </div>
            </div>
        </footer>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
