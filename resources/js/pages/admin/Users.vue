<script setup lang="ts">
import { Deferred, Head, router, useForm } from '@inertiajs/vue3';
import { Search, ShieldCheck } from '@lucide/vue';
import { ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Paginated, Tone } from '@/types/sid';

type UserRow = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    /** staff sign in with a username, so only they have credentials to edit. */
    manageable_credentials: boolean;
    role: string;
    role_label: string;
    position: string | null;
    official_position: string | null;
    status: string;
    status_label: string;
    tone: Tone;
    two_factor: boolean;
    registered: string | null;
};

const props = defineProps<{
    // deferred, so absent while the shell renders.
    users?: Paginated<UserRow>;
    roles: { value: string; label: string }[];
    statuses: { value: string; label: string }[];
    officialPositions: { value: string; label: string }[];
    filter: { role: string; search: string };
}>();

const search = ref(props.filter.search ?? '');
const editing = ref<UserRow | null>(null);
const credentialing = ref<UserRow | null>(null);

const form = useForm({
    role: '',
    account_status: '',
    position: '',
    official_position: '',
});

// a blank password means "keep the current one" — renaming an account and
// resetting its password are separate jobs.
const credentialForm = useForm({
    username: '',
    password: '',
    password_confirmation: '',
});

function apply(patch: Record<string, string> = {}): void {
    router.get(
        '/admin/users',
        { ...props.filter, search: search.value || undefined, ...patch },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}

function openEdit(user: UserRow): void {
    editing.value = user;
    form.role = user.role;
    form.account_status = user.status;
    form.position = user.position ?? '';
    form.official_position = user.official_position ?? '';
    form.clearErrors();
}

function save(): void {
    if (!editing.value) {
        return;
    }

    form.patch(`/admin/users/${editing.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (editing.value = null),
    });
}

function openCredentials(user: UserRow): void {
    credentialing.value = user;
    credentialForm.reset();
    credentialForm.username = user.username ?? '';
    credentialForm.clearErrors();
}

function saveCredentials(): void {
    if (!credentialing.value) {
        return;
    }

    credentialForm.patch(`/admin/users/${credentialing.value.id}/credentials`, {
        preserveScroll: true,
        onSuccess: () => {
            credentialing.value = null;
            credentialForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Pengguna & Peran" />

    <div class="space-y-6">
        <DashboardHeader
            title="Pengguna & peran"
            description="Kelola akun internal, peran, dan status akun pengguna sistem."
        />

        <div class="flex flex-wrap items-end gap-3">
            <form
                class="relative min-w-[220px] flex-1"
                @submit.prevent="apply()"
            >
                <Search
                    :size="18"
                    :stroke-width="1.5"
                    class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-ink-400"
                    aria-hidden="true"
                />
                <label for="search-users" class="sr-only"
                    >Cari nama atau email</label
                >
                <input
                    id="search-users"
                    v-model="search"
                    type="search"
                    placeholder="Cari nama atau email…"
                    class="h-11 w-full rounded-md border border-line-300 bg-white pr-3 pl-10 text-body-sm focus:border-brand-500 focus:outline-none"
                />
            </form>
            <select
                :value="filter.role ?? ''"
                aria-label="Filter peran"
                class="h-11 rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                @change="
                    apply({ role: ($event.target as HTMLSelectElement).value })
                "
            >
                <option value="">Semua peran</option>
                <option v-for="r in roles" :key="r.value" :value="r.value">
                    {{ r.label }}
                </option>
            </select>
        </div>

        <!-- phones get a card per account. four columns cannot hold an e-mail
             address and two actions inside a phone's width, and the wrapper
             clips rather than scrolls, so the actions were being cut off. same
             pattern as the staff tables. -->
        <Deferred data="users">
            <template #fallback>
                <SkeletonList :rows="6" :columns="4" label="Memuat pengguna" />
            </template>

            <template v-if="users">
                <ul v-if="users.data.length" class="space-y-3 md:hidden">
                    <li
                        v-for="u in users.data"
                        :key="u.id"
                        class="rounded-card border border-line-200 bg-white p-4"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-ink-900">
                                    {{ u.name }}
                                </p>
                                <p class="mt-0.5 text-xs text-ink-500">
                                    {{ u.email }}
                                </p>
                                <p
                                    v-if="u.position"
                                    class="text-xs text-ink-500"
                                >
                                    {{ u.position }}
                                </p>
                            </div>
                            <StatusChip
                                :label="u.status_label"
                                :tone="u.tone"
                                size="sm"
                            />
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700"
                            >
                                <ShieldCheck
                                    v-if="u.two_factor"
                                    :size="12"
                                    :stroke-width="2"
                                    aria-hidden="true"
                                />
                                {{ u.role_label }}
                            </span>
                            <span
                                v-if="u.username"
                                class="text-xs text-ink-400"
                            >
                                Masuk sebagai
                                <span class="font-medium text-ink-700">{{
                                    u.username
                                }}</span>
                            </span>
                        </div>

                        <div
                            class="mt-3 flex flex-wrap gap-2 border-t border-line-200 pt-3"
                        >
                            <button
                                type="button"
                                class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
                                @click="openEdit(u)"
                            >
                                Ubah
                            </button>
                            <button
                                v-if="u.manageable_credentials"
                                type="button"
                                class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
                                @click="openCredentials(u)"
                            >
                                Kredensial
                            </button>
                        </div>
                    </li>
                </ul>

                <div
                    v-if="users.data.length"
                    class="hidden overflow-hidden rounded-card border border-line-200 bg-white md:block"
                >
                    <table class="w-full border-collapse text-body-sm">
                        <thead>
                            <tr
                                class="border-b border-line-200 bg-surface-50 text-left"
                            >
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-ink-900"
                                >
                                    Nama
                                </th>
                                <th
                                    scope="col"
                                    class="hidden px-4 py-3 font-semibold text-ink-900 md:table-cell"
                                >
                                    Peran
                                </th>
                                <th
                                    scope="col"
                                    class="hidden px-4 py-3 font-semibold text-ink-900 sm:table-cell"
                                >
                                    Status
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-right font-semibold text-ink-900"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="u in users.data"
                                :key="u.id"
                                class="border-b border-line-200 last:border-0"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ink-900">
                                        {{ u.name }}
                                    </p>
                                    <p class="text-xs text-ink-500">
                                        {{ u.email
                                        }}<span v-if="u.position">
                                            · {{ u.position }}</span
                                        >
                                    </p>
                                    <p
                                        v-if="u.username"
                                        class="mt-1 text-xs text-ink-400"
                                    >
                                        Masuk sebagai
                                        <span
                                            class="font-medium text-ink-700"
                                            >{{ u.username }}</span
                                        >
                                    </p>
                                </td>
                                <td class="hidden px-4 py-3 md:table-cell">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700"
                                    >
                                        <ShieldCheck
                                            v-if="u.two_factor"
                                            :size="12"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        {{ u.role_label }}
                                    </span>
                                </td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <StatusChip
                                        :label="u.status_label"
                                        :tone="u.tone"
                                        size="sm"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex flex-wrap items-center justify-end gap-x-4 gap-y-1"
                                    >
                                        <button
                                            type="button"
                                            class="text-body-sm font-semibold text-brand-600 hover:underline"
                                            @click="openEdit(u)"
                                        >
                                            Ubah
                                        </button>
                                        <button
                                            v-if="u.manageable_credentials"
                                            type="button"
                                            class="text-body-sm font-semibold text-brand-600 hover:underline"
                                            @click="openCredentials(u)"
                                        >
                                            Kredensial
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <EmptyState
                    v-else
                    title="Tidak ada pengguna yang cocok"
                    icon="users"
                />

                <Pagination
                    :links="users.links"
                    :from="users.from"
                    :to="users.to"
                    :total="users.total"
                />
            </template>
        </Deferred>
    </div>

    <!-- Edit modal -->
    <Teleport to="body">
        <div
            v-if="editing"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="editing = null"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Ubah {{ editing.name }}</h2>
                <p class="mt-1 text-body-sm text-ink-500">
                    {{ editing.email }}
                </p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label
                            for="u-role"
                            class="block text-label text-ink-700 uppercase"
                            >Peran</label
                        >
                        <select
                            id="u-role"
                            v-model="form.role"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option
                                v-for="r in roles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.role"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.role }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="u-status"
                            class="block text-label text-ink-700 uppercase"
                            >Status akun</label
                        >
                        <select
                            id="u-status"
                            v-model="form.account_status"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option
                                v-for="s in statuses"
                                :key="s.value"
                                :value="s.value"
                            >
                                {{ s.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            for="u-position"
                            class="block text-label text-ink-700 uppercase"
                            >Jabatan</label
                        >
                        <input
                            id="u-position"
                            v-model="form.position"
                            type="text"
                            placeholder="Contoh: Kepala Kampung Biatan Ilir"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-ink-500">
                            Dicetak di bawah tanda tangan pada surat yang
                            ditandatangani.
                        </p>
                    </div>

                    <!-- Signing office: only meaningful for Staff Pejabat, and
                         it decides which letters route to them. -->
                    <div v-if="form.role === 'official'">
                        <label
                            for="u-official-position"
                            class="block text-label text-ink-700 uppercase"
                            >Jabatan penanda tangan</label
                        >
                        <select
                            id="u-official-position"
                            v-model="form.official_position"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">— Pilih jabatan —</option>
                            <option
                                v-for="p in officialPositions"
                                :key="p.value"
                                :value="p.value"
                            >
                                {{ p.label }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.official_position"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.official_position }}
                        </p>
                        <p v-else class="mt-1 text-xs text-ink-500">
                            Surat yang ditujukan ke jabatan ini akan masuk ke
                            antrean tanda tangan pengguna ini.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="editing = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="save"
                    >
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- Credentials modal: sign-in name and password for staff accounts. -->
    <Teleport to="body">
        <div
            v-if="credentialing"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="credentialing = null"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Kredensial masuk</h2>
                <p class="mt-1 text-body-sm text-ink-500">
                    {{ credentialing.name }} · {{ credentialing.role_label }}
                </p>

                <form class="mt-5 space-y-4" @submit.prevent="saveCredentials">
                    <div>
                        <label
                            for="u-username"
                            class="block text-label text-ink-700 uppercase"
                            >Nama pengguna</label
                        >
                        <input
                            id="u-username"
                            v-model="credentialForm.username"
                            type="text"
                            required
                            autocomplete="off"
                            spellcheck="false"
                            autocapitalize="none"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-ink-500">
                            Diawali huruf, minimal 3 karakter. Hanya huruf
                            kecil, angka, titik, garis bawah, atau strip.
                        </p>
                        <p
                            v-if="credentialForm.errors.username"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ credentialForm.errors.username }}
                        </p>
                    </div>

                    <div class="border-t border-line-200 pt-4">
                        <label
                            for="u-password"
                            class="block text-label text-ink-700 uppercase"
                            >Kata sandi baru</label
                        >
                        <input
                            id="u-password"
                            v-model="credentialForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Kosongkan bila tidak diubah"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="credentialForm.errors.password"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ credentialForm.errors.password }}
                        </p>
                    </div>

                    <div v-if="credentialForm.password">
                        <label
                            for="u-password-confirm"
                            class="block text-label text-ink-700 uppercase"
                            >Ulangi kata sandi</label
                        >
                        <input
                            id="u-password-confirm"
                            v-model="credentialForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p class="mt-2 text-xs text-ink-500">
                            Mengubah kata sandi akan mengeluarkan semua sesi
                            yang sedang aktif pada akun ini.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                            @click="credentialing = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="credentialForm.processing"
                            class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
