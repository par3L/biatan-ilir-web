<script setup lang="ts">
/**
 * service dashboard shell.
 *
 * the sidebar is built from the signed-in role, so an operator never sees a
 * link they would be refused at. the server still authorises every request —
 * hiding a link is a courtesy, not a control.
 */
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Archive,
    Building2,
    ChartNoAxesColumn,
    ChevronDown,
    FilePlus2,
    Files,
    FileText,
    LayoutDashboard,
    LayoutTemplate,
    LogOut,
    Menu,
    Newspaper,
    PenLine,
    ScrollText,
    Settings,
    ShieldCheck,
    UserCheck,
    Users,
    X,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, watch } from 'vue';
import BrandMark from '@/components/sid/BrandMark.vue';
import { Toaster } from '@/components/ui/sonner';
import { initials } from '@/lib/format';
import { useSessionStore } from '@/stores/session';
import { useUiStore } from '@/stores/ui';

type MenuItem = {
    label: string;
    href: string;
    icon: LucideIcon;
    badge?: number;
    show: boolean;
};

type MenuGroup = {
    /** section heading; omitted for the top (unlabelled) group. */
    label?: string;
    items: MenuItem[];
};

const page = usePage();

// identity and permissions come from the session store, which derives them from
// the server-shared props; the drawers are local interface state.
const session = useSessionStore();
const ui = useUiStore();

const url = computed(() => page.url);

// close any open drawer when the user navigates to another page.
watch(url, () => ui.closeAll());

const menu = computed<MenuGroup[]>(() => {
    const groups: MenuGroup[] = [
        {
            items: [
                {
                    label: 'Dasbor',
                    href: '/dashboard',
                    icon: LayoutDashboard,
                    show: true,
                },
                {
                    label: 'Ajukan surat',
                    href: '/submissions/new',
                    icon: FilePlus2,
                    show: !session.isStaff,
                },
                {
                    label: 'Pengajuan saya',
                    href: '/submissions',
                    icon: Files,
                    show: !session.isStaff,
                },
                {
                    label: 'Data warga RT saya',
                    href: '/rt/residents',
                    icon: Users,
                    show: session.isRtLeader,
                },
            ],
        },
        {
            label: 'Pelayanan',
            items: [
                {
                    label: 'Antrean verifikasi',
                    href: '/staff/queue',
                    icon: ScrollText,
                    badge: session.queue.verification,
                    show: session.canVerify,
                },
                {
                    label: 'Tanda tangan',
                    href: '/validation',
                    icon: PenLine,
                    badge: session.queue.validation,
                    show: session.canValidate,
                },
                {
                    label: 'Data warga',
                    href: '/staff/residents',
                    icon: Users,
                    show: session.canManageResidents,
                },
                {
                    label: 'Verifikasi akun',
                    href: '/staff/accounts',
                    icon: UserCheck,
                    show: session.canVerify,
                },
                {
                    label: 'Arsip surat',
                    href: '/staff/archive',
                    icon: Archive,
                    show: session.canManageResidents,
                },
                {
                    label: 'Laporan',
                    href: '/staff/reports',
                    icon: ChartNoAxesColumn,
                    show: session.canManageResidents,
                },
            ],
        },
        {
            label: 'Publikasi',
            items: [
                {
                    label: 'Kelola konten',
                    href: '/publikasi/content',
                    icon: Newspaper,
                    show: session.canManageContent,
                },
                {
                    label: 'Halaman depan',
                    href: '/publikasi/home',
                    icon: LayoutTemplate,
                    show: session.canManageContent,
                },
                {
                    label: 'Katalog layanan',
                    href: '/publikasi/letter-types',
                    icon: FileText,
                    show: session.canManageContent,
                },
                {
                    label: 'Profil & teks depan',
                    href: '/publikasi/profile',
                    icon: Building2,
                    show: session.canManageContent,
                },
                {
                    label: 'Struktur perangkat',
                    href: '/publikasi/officials',
                    icon: Users,
                    show: session.canManageContent,
                },
            ],
        },
        {
            label: 'Sistem',
            items: [
                {
                    label: 'Pengguna & peran',
                    href: '/admin/users',
                    icon: ShieldCheck,
                    show: session.canManageUsers,
                },
                {
                    label: 'Log audit',
                    href: '/admin/audit',
                    icon: ScrollText,
                    show: session.canViewAudit,
                },
                {
                    label: 'Pengaturan akun',
                    href: '/settings/profile',
                    icon: Settings,
                    show: true,
                },
            ],
        },
    ];

    // drop hidden items, then any group left empty.
    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => item.show),
        }))
        .filter((group) => group.items.length > 0);
});

function active(href: string): boolean {
    return (
        url.value === href ||
        url.value.startsWith(`${href}/`) ||
        url.value.startsWith(`${href}?`)
    );
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-surface-50">
        <a
            href="#dashboard-content"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-paper"
        >
            Lompat ke konten utama
        </a>

        <!-- Top bar -->
        <header
            class="sticky top-0 z-40 flex h-16 items-center gap-3 border-b border-line-200 bg-white px-4 sm:px-6"
        >
            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-md border border-line-300 text-ink-700 lg:hidden"
                :aria-expanded="ui.sidebarOpen"
                @click="ui.toggleSidebar()"
            >
                <span class="sr-only">Buka menu navigasi</span>
                <X v-if="ui.sidebarOpen" :size="20" :stroke-width="1.5" />
                <Menu v-else :size="20" :stroke-width="1.5" />
            </button>

            <Link href="/" class="flex items-center gap-2.5">
                <BrandMark :size="36" />
                <span class="hidden leading-tight sm:block">
                    <span
                        class="block font-heading text-body-sm font-bold text-ink-900"
                    >
                        Kampung
                        {{ session.village?.village_name ?? 'Biatan Ilir' }}
                    </span>
                    <span class="block text-xs text-ink-500"
                        >Sistem Informasi Kampung</span
                    >
                </span>
            </Link>

            <div class="relative ml-auto">
                <button
                    type="button"
                    class="flex h-11 items-center gap-2.5 rounded-md border border-line-200 pr-3 pl-2 transition-colors duration-150 hover:bg-surface-50"
                    :aria-expanded="ui.accountMenuOpen"
                    @click="ui.toggleAccountMenu()"
                >
                    <span
                        class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-body-sm font-semibold text-brand-700"
                        aria-hidden="true"
                    >
                        {{ initials(session.user?.name ?? '?') }}
                    </span>
                    <span class="hidden text-left leading-tight sm:block">
                        <span
                            class="block text-body-sm font-semibold text-ink-900"
                            >{{ session.user?.name }}</span
                        >
                        <span class="block text-xs text-ink-500">{{
                            session.roleLabel
                        }}</span>
                    </span>
                    <ChevronDown
                        :size="16"
                        :stroke-width="1.5"
                        class="text-ink-500"
                        aria-hidden="true"
                    />
                </button>

                <div
                    v-if="ui.accountMenuOpen"
                    class="absolute right-0 z-50 mt-2 w-56 rounded-card border border-line-200 bg-white p-1.5 shadow-md"
                >
                    <div class="border-b border-line-200 px-3 py-2">
                        <p
                            class="truncate text-body-sm font-semibold text-ink-900"
                        >
                            {{ session.user?.name }}
                        </p>
                        <p class="truncate text-xs text-ink-500">
                            {{ session.user?.email }}
                        </p>
                    </div>
                    <Link
                        href="/settings/profile"
                        class="mt-1 block rounded-md px-3 py-2 text-body-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700"
                    >
                        Pengaturan akun
                    </Link>
                    <Link
                        href="/"
                        class="block rounded-md px-3 py-2 text-body-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700"
                    >
                        Lihat portal publik
                    </Link>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-body-sm text-destructive hover:bg-state-reject-bg"
                        @click="logout"
                    >
                        <LogOut
                            :size="15"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                        Keluar
                    </button>
                </div>
            </div>
        </header>

        <div class="mx-auto flex w-full max-w-[1400px]">
            <!-- Sidebar -->
            <aside
                class="fixed inset-x-0 top-16 bottom-0 z-30 w-full shrink-0 overflow-y-auto border-r border-line-200 bg-white px-3 py-5 lg:sticky lg:top-16 lg:block lg:h-[calc(100vh-4rem)] lg:w-64"
                :class="ui.sidebarOpen ? 'block' : 'hidden'"
            >
                <nav class="space-y-6" aria-label="Navigasi dasbor">
                    <div
                        v-for="(group, index) in menu"
                        :key="index"
                        class="space-y-1"
                    >
                        <p
                            v-if="group.label"
                            class="px-3 pb-1 text-label text-ink-400 uppercase"
                        >
                            {{ group.label }}
                        </p>

                        <!-- prefetch on hover so a staff member's next screen is
                             already loading before they click it. -->
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            prefetch
                            class="flex items-center gap-3 rounded-md px-3 py-2.5 text-body-sm font-medium transition-colors duration-150"
                            :class="
                                active(item.href)
                                    ? 'bg-brand-50 text-brand-700'
                                    : 'text-ink-700 hover:bg-surface-50 hover:text-brand-700'
                            "
                            :aria-current="
                                active(item.href) ? 'page' : undefined
                            "
                        >
                            <component
                                :is="item.icon"
                                :size="18"
                                :stroke-width="1.5"
                                aria-hidden="true"
                                class="shrink-0"
                            />
                            <span class="flex-1">{{ item.label }}</span>
                            <span
                                v-if="item.badge"
                                class="inline-flex min-w-6 items-center justify-center rounded-full bg-cta-600 px-1.5 py-0.5 text-xs font-semibold text-cta-ink tabular"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>
                    </div>
                </nav>
            </aside>

            <main
                id="dashboard-content"
                class="screen-panel min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8"
            >
                <slot />
            </main>
        </div>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
