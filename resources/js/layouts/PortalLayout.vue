<script setup lang="ts">
/**
 * public portal shell: sticky white header, content, dark teal footer.
 *
 * layout is deliberately conventional — logo left, navigation right, footer
 * sitemap. nobody should have to learn the interface (design system §1).
 */
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    FileText,
    House,
    Menu,
    Newspaper,
    ShieldCheck,
    X,
} from '@lucide/vue';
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

// identity comes from the session store (derived from the server-shared props);
// the drawers and dropdowns are client-only interface state.
const session = useSessionStore();
const ui = useUiStore();

const url = computed(() => page.url);

const navigation: Nav[] = [
    { label: 'Beranda', href: '/' },
    {
        label: 'Profil Kampung',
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
    { label: 'Layanan E-Surat', href: '/services' },
    { label: 'Berita', href: '/news' },
];

// close the mobile drawer and any dropdown when the user navigates away.
watch(url, () => ui.closeAll());

function active(href: string): boolean {
    return href === '/' ? url.value === '/' : url.value.startsWith(href);
}

/**
 * the phone's primary navigation, shown as a bottom bar below `md`.
 *
 * the header keeps its hamburger for the full sitemap, but a drawer is a poor
 * home for the things people actually come here to do: Nielsen Norman's work
 * on hidden navigation measures a ~21% drop in task completion when the main
 * destinations live behind a menu button. these four sit permanently in the
 * bottom third of the screen — the area a thumb reaches without regripping,
 * which is how both Material Design and Apple's HIG place primary navigation.
 *
 * four items, not more: past five the targets fall under the 44px minimum on a
 * 360px screen. "Profil" and "Potensi" stay in the drawer because they are
 * browsing, not tasks.
 */
const bottomNav = [
    { label: 'Beranda', href: '/', icon: House },
    { label: 'Layanan', href: '/services', icon: FileText },
    { label: 'Berita', href: '/news', icon: Newspaper },
    { label: 'Cek Surat', href: '/verify', icon: ShieldCheck },
];

const currentYear = new Date().getFullYear();
</script>

<template>
    <!-- the bottom padding is the mobile navigation bar's footprint. without
         it the fixed bar sits on top of the last rows of the footer, and the
         builder credit is unreachable on a phone. removed at md, where the bar
         is not rendered at all. -->
    <div
        class="flex min-h-screen flex-col bg-white pb-[calc(3.5rem+env(safe-area-inset-bottom))] md:pb-0"
    >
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
                <!-- min-w-0 lets the wordmark shrink instead of pushing the
                     menu button off-screen on a narrow phone; the lines then
                     truncate rather than wrapping out of the 72px header. -->
                <Link
                    href="/"
                    class="flex min-w-0 items-center gap-2.5 sm:gap-3"
                >
                    <BrandMark :size="44" />
                    <span class="min-w-0 leading-tight">
                        <span
                            class="block truncate font-heading text-body-sm font-bold text-ink-900 sm:text-body"
                        >
                            Kampung
                            {{ session.village?.village_name ?? 'Biatan Ilir' }}
                        </span>
                        <span class="block truncate text-xs text-ink-500">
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
                        <!-- prefetch on hover: the destination is fetched while
                             the pointer rests on the item, so the click resolves
                             from cache and the page swaps instantly. -->
                        <Link
                            :href="item.href"
                            prefetch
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
                                prefetch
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

                    <!-- no sign-up link: accounts are not self-registered. the
                         office adds a resident's data and issues the account. -->
                    <Link
                        v-else
                        href="/login"
                        class="hidden h-11 items-center rounded-md bg-brand-600 px-4 text-body-sm font-semibold text-paper transition-colors duration-150 hover:bg-brand-700 sm:inline-flex"
                    >
                        Masuk
                    </Link>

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
            <!-- the open drawer is taller than a phone screen once every child
                 link is listed, and it lives inside a sticky header, so it gets
                 its own scroll area capped to the space below the bar. -->
            <nav
                v-if="ui.portalMenuOpen"
                id="mobile-menu"
                class="max-h-[calc(100dvh-72px)] overflow-y-auto overscroll-contain border-t border-line-200 bg-white px-4 py-3 lg:hidden"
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
                        class="flex min-h-11 items-center rounded-md py-2 pr-3 pl-7 text-body-sm text-ink-500"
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
                    <Link
                        v-else
                        href="/login"
                        class="inline-flex h-11 items-center justify-center rounded-md bg-brand-600 px-4 font-semibold text-paper"
                    >
                        Masuk
                    </Link>
                </div>
            </nav>
        </header>

        <main id="main-content" class="flex-1">
            <slot />
        </main>

        <!-- no top margin: every page section already fills the screen and
             carries its own padding, so an extra gap here just reads as a hole
             between the content and the footer. -->
        <footer class="bg-brand-900 text-paper">
            <div class="mx-auto max-w-[1200px] px-4 py-12 sm:px-6 sm:py-14">
                <!-- two columns as early as 40rem: stacking all four on a phone
                     made the footer longer than the page it belongs to. -->
                <div class="grid gap-8 sm:grid-cols-2 sm:gap-10 lg:grid-cols-4">
                    <div>
                        <p class="font-heading text-h4 text-paper">
                            Pemerintah Kampung
                            {{ session.village?.village_name }}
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
                                    >Katalog layanan e-surat</Link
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
                    class="mt-10 flex flex-col gap-3 border-t border-white/15 pt-6 text-body-sm text-brand-100 sm:mt-12 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p>
                        © {{ currentYear }} Pemerintah Kampung
                        {{ session.village?.village_name }}. Seluruh hak cipta
                        dilindungi.
                    </p>
                    <p id="privacy-policy">
                        Data pribadi warga dilindungi sesuai UU No. 27 Tahun
                        2022 tentang Pelindungan Data Pribadi.
                    </p>
                </div>

                <!-- builder credit. deliberately the quietest line in the
                     footer: smaller type and a lower-contrast colour than the
                     copyright above it, because this is a reference only and
                     must not compete with the village's own identity. -->
                <div class="mt-5 flex items-center gap-2">
                    <img
                        src="/logo_kkn.webp"
                        alt=""
                        width="235"
                        height="256"
                        class="size-5 shrink-0 object-contain opacity-80"
                        loading="lazy"
                        decoding="async"
                    />
                    <p class="text-xs text-brand-100/70">
                        Dikembangkan oleh KKN 52 Biatan Ilir
                    </p>
                </div>
            </div>
        </footer>

        <!-- primary navigation for a phone, pinned in the thumb zone.
             `md:hidden`, so nothing about the desktop layout is touched.

             `pb-[env(safe-area-inset-bottom)]` keeps the labels clear of the
             iphone home indicator; on every other device the inset is 0 and the
             bar sits flush. the matching spacer on the wrapper is what stops
             the bar covering the last of the footer. -->
        <nav
            class="fixed inset-x-0 bottom-0 z-40 border-t border-line-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
            aria-label="Navigasi cepat"
        >
            <ul class="flex">
                <li v-for="item in bottomNav" :key="item.href" class="flex-1">
                    <Link
                        :href="item.href"
                        class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 text-center transition-colors duration-150"
                        :class="
                            active(item.href)
                                ? 'text-brand-700'
                                : 'text-ink-500 hover:text-brand-600'
                        "
                        :aria-current="active(item.href) ? 'page' : undefined"
                    >
                        <component
                            :is="item.icon"
                            :size="21"
                            :stroke-width="active(item.href) ? 2 : 1.5"
                            aria-hidden="true"
                        />
                        <!-- 11px is below the body minimum on purpose: this is
                             a label under an icon, not running text, and the
                             tap target is the whole 56px cell. -->
                        <span class="text-[0.6875rem] leading-none font-medium">
                            {{ item.label }}
                        </span>
                    </Link>
                </li>
            </ul>
        </nav>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
