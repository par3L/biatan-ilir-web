<script setup lang="ts">
/**
 * the editor behind the public /structure page.
 *
 * the structure is a tree, so the list is drawn as one: each officer sits under
 * their supervisor and is indented by depth. that is the shape a village office
 * already has on paper, and it makes a mistake — somebody parked under the
 * wrong kaur — visible without opening anything.
 */
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    Pencil,
    Trash2,
    UserPlus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';

type Official = {
    id: number;
    name: string;
    position: string;
    supervisor_id: number | null;
    supervisor: string | null;
    photo: string | null;
    main_duties: string | null;
    term: string | null;
    office_contact: string | null;
    office_email: string | null;
    active: boolean;
    sort_order: number;
};

const props = defineProps<{
    officials: Official[];
    candidates: { id: number; label: string }[];
}>();

/**
 * flatten the tree into rows carrying their depth.
 *
 * built iteratively from a child index rather than by recursion so a record
 * whose supervisor was deleted mid-session still appears: anything not reached
 * from a root is appended at the end instead of vanishing from the screen.
 */
const rows = computed<{ official: Official; depth: number }[]>(() => {
    const children = new Map<number | null, Official[]>();

    for (const official of props.officials) {
        const bucket = children.get(official.supervisor_id) ?? [];

        bucket.push(official);
        children.set(official.supervisor_id, bucket);
    }

    const out: { official: Official; depth: number }[] = [];
    const seen = new Set<number>();

    const walk = (parent: number | null, depth: number): void => {
        for (const official of children.get(parent) ?? []) {
            if (seen.has(official.id)) {
                continue;
            }

            seen.add(official.id);
            out.push({ official, depth });
            walk(official.id, depth + 1);
        }
    };

    walk(null, 0);

    for (const official of props.officials) {
        if (!seen.has(official.id)) {
            out.push({ official, depth: 0 });
        }
    }

    return out;
});

const editing = ref<Official | null>(null);
const modal = ref(false);
const photoPreview = ref<string | null>(null);

const form = useForm<{
    name: string;
    position: string;
    supervisor_id: string;
    main_duties: string;
    term: string;
    office_contact: string;
    office_email: string;
    active: boolean;
    sort_order: number;
    photo: File | null;
    remove_photo: boolean;
}>({
    name: '',
    position: '',
    supervisor_id: '',
    main_duties: '',
    term: '',
    office_contact: '',
    office_email: '',
    active: true,
    sort_order: 0,
    photo: null,
    remove_photo: false,
});

/** everyone except the row being edited — nobody may report to themselves. */
const supervisorOptions = computed(() =>
    props.candidates.filter((c) => c.id !== editing.value?.id),
);

function open(official: Official | null): void {
    editing.value = official;
    photoPreview.value = official?.photo ?? null;
    form.clearErrors();
    form.defaults({
        name: official?.name ?? '',
        position: official?.position ?? '',
        supervisor_id: official?.supervisor_id
            ? String(official.supervisor_id)
            : '',
        main_duties: official?.main_duties ?? '',
        term: official?.term ?? '',
        office_contact: official?.office_contact ?? '',
        office_email: official?.office_email ?? '',
        active: official?.active ?? true,
        sort_order: official?.sort_order ?? props.officials.length,
        photo: null,
        remove_photo: false,
    });
    form.reset();
    modal.value = true;
}

function pickPhoto(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    form.photo = file;
    form.remove_photo = false;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function dropPhoto(): void {
    form.photo = null;
    form.remove_photo = true;
    photoPreview.value = null;
}

function save(): void {
    const url = editing.value
        ? `/publikasi/officials/${editing.value.id}`
        : '/publikasi/officials';

    // always a post: a patch body would not be parsed as multipart by php, and
    // every save may carry a photo.
    form.post(url, {
        forceFormData: true,
        onSuccess: () => {
            modal.value = false;
        },
    });
}

function toggle(official: Official): void {
    router.post(
        `/publikasi/officials/${official.id}/toggle`,
        {},
        { preserveScroll: true },
    );
}

function remove(official: Official): void {
    if (
        !window.confirm(
            `Hapus ${official.name} dari struktur? Bawahannya akan dipindahkan ke atasan yang sama.`,
        )
    ) {
        return;
    }

    router.delete(`/publikasi/officials/${official.id}`, {
        preserveScroll: true,
    });
}

/** move a row one step up or down and persist the whole new order. */
function move(index: number, delta: number): void {
    const order = rows.value.map((row) => row.official.id);
    const target = index + delta;

    if (target < 0 || target >= order.length) {
        return;
    }

    [order[index], order[target]] = [order[target], order[index]];

    router.post(
        '/publikasi/officials/order',
        { order },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Struktur Perangkat" />

    <div class="space-y-6">
        <DashboardHeader
            title="Struktur perangkat kampung"
            description="Susunan yang tampil pada halaman publik /structure. Hanya kontak dinas yang boleh dicantumkan."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                    @click="open(null)"
                >
                    <UserPlus
                        :size="17"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Tambah perangkat
                </button>
            </template>
        </DashboardHeader>

        <EmptyState
            v-if="!rows.length"
            title="Belum ada perangkat kampung"
            message="Tambahkan Kepala Kampung terlebih dahulu, lalu perangkat di bawahnya."
            icon="users"
        />

        <ul v-else class="space-y-2">
            <li
                v-for="(row, index) in rows"
                :key="row.official.id"
                :style="{
                    marginInlineStart: `${Math.min(row.depth, 3) * 1.25}rem`,
                }"
            >
                <div
                    class="flex flex-wrap items-start gap-4 rounded-card border border-line-200 bg-white p-4"
                    :class="{ 'opacity-60': !row.official.active }"
                >
                    <img
                        v-if="row.official.photo"
                        :src="row.official.photo"
                        alt=""
                        class="size-12 shrink-0 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-50 font-heading font-bold text-brand-700"
                        aria-hidden="true"
                    >
                        {{ row.official.name.charAt(0) }}
                    </span>

                    <!-- min-w-0 + break-words: a long jabatan such as "Kepala
                         Urusan Perencanaan dan Keuangan" must wrap inside the
                         card rather than set a width the row cannot shrink
                         under. -->
                    <div class="min-w-0 flex-1 basis-64">
                        <p
                            class="text-body font-semibold break-words text-ink-900"
                        >
                            {{ row.official.name }}
                        </p>
                        <p class="text-body-sm break-words text-brand-700">
                            {{ row.official.position }}
                        </p>
                        <p
                            v-if="row.official.supervisor"
                            class="mt-0.5 text-xs break-words text-ink-500"
                        >
                            Atasan: {{ row.official.supervisor }}
                        </p>
                        <p
                            v-if="row.official.main_duties"
                            class="mt-1.5 line-clamp-2 text-body-sm break-words text-ink-500"
                        >
                            {{ row.official.main_duties }}
                        </p>
                        <p
                            v-if="!row.official.active"
                            class="mt-1.5 inline-flex rounded-full bg-surface-100 px-2 py-0.5 text-xs font-medium text-ink-500"
                        >
                            Disembunyikan dari portal
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-1">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-md border border-line-200 text-ink-500 hover:border-brand-500 hover:text-brand-700 disabled:opacity-40"
                            :disabled="index === 0"
                            aria-label="Naikkan urutan"
                            @click="move(index, -1)"
                        >
                            <ArrowUp :size="16" :stroke-width="1.5" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-md border border-line-200 text-ink-500 hover:border-brand-500 hover:text-brand-700 disabled:opacity-40"
                            :disabled="index === rows.length - 1"
                            aria-label="Turunkan urutan"
                            @click="move(index, 1)"
                        >
                            <ArrowDown :size="16" :stroke-width="1.5" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-md border border-line-200 text-ink-500 hover:border-brand-500 hover:text-brand-700"
                            :aria-label="
                                row.official.active
                                    ? 'Sembunyikan dari portal'
                                    : 'Tampilkan di portal'
                            "
                            @click="toggle(row.official)"
                        >
                            <Eye
                                v-if="row.official.active"
                                :size="16"
                                :stroke-width="1.5"
                            />
                            <EyeOff v-else :size="16" :stroke-width="1.5" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-md border border-line-200 text-ink-500 hover:border-brand-500 hover:text-brand-700"
                            aria-label="Ubah"
                            @click="open(row.official)"
                        >
                            <Pencil :size="16" :stroke-width="1.5" />
                        </button>
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-md border border-line-200 text-ink-500 hover:border-destructive hover:text-destructive"
                            aria-label="Hapus"
                            @click="remove(row.official)"
                        >
                            <Trash2 :size="16" :stroke-width="1.5" />
                        </button>
                    </div>
                </div>
            </li>
        </ul>
    </div>

    <Teleport to="body">
        <div
            v-if="modal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="official-title"
            @click.self="modal = false"
            @keydown.esc="modal = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 id="official-title" class="text-h3 text-ink-900">
                    {{ editing ? 'Ubah perangkat' : 'Tambah perangkat' }}
                </h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="of-name"
                            class="block text-label text-ink-700 uppercase"
                        >
                            Nama <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="of-name"
                            v-model="form.name"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="of-position"
                            class="block text-label text-ink-700 uppercase"
                        >
                            Jabatan <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="of-position"
                            v-model="form.position"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.position"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.position }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            for="of-supervisor"
                            class="block text-label text-ink-700 uppercase"
                            >Atasan langsung</label
                        >
                        <select
                            id="of-supervisor"
                            v-model="form.supervisor_id"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">
                                Tidak ada — pimpinan tertinggi
                            </option>
                            <option
                                v-for="candidate in supervisorOptions"
                                :key="candidate.id"
                                :value="String(candidate.id)"
                            >
                                {{ candidate.label }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-ink-500">
                            Kosongkan hanya untuk Kepala Kampung. Halaman publik
                            menampilkan perangkat tanpa atasan sebagai pimpinan.
                        </p>
                        <p
                            v-if="form.errors.supervisor_id"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.supervisor_id }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            for="of-duties"
                            class="block text-label text-ink-700 uppercase"
                            >Tugas pokok</label
                        >
                        <textarea
                            id="of-duties"
                            v-model="form.main_duties"
                            rows="3"
                            class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.main_duties"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.main_duties }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="of-term"
                            class="block text-label text-ink-700 uppercase"
                            >Masa jabatan</label
                        >
                        <input
                            id="of-term"
                            v-model="form.term"
                            type="text"
                            placeholder="2022–2028"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label
                            for="of-order"
                            class="block text-label text-ink-700 uppercase"
                            >Urutan tampil</label
                        >
                        <input
                            id="of-order"
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            max="999"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label
                            for="of-contact"
                            class="block text-label text-ink-700 uppercase"
                            >Telepon dinas</label
                        >
                        <input
                            id="of-contact"
                            v-model="form.office_contact"
                            type="tel"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label
                            for="of-email"
                            class="block text-label text-ink-700 uppercase"
                            >Email dinas</label
                        >
                        <input
                            id="of-email"
                            v-model="form.office_email"
                            type="email"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.office_email"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.office_email }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-label text-ink-700 uppercase">Foto</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-3">
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                alt=""
                                class="size-14 rounded-full object-cover"
                            />
                            <input
                                id="of-photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="min-w-0 flex-1 cursor-pointer rounded-md border border-line-300 bg-white text-body-sm text-ink-700 file:mr-3 file:cursor-pointer file:border-0 file:bg-surface-100 file:px-4 file:py-2.5 file:font-semibold file:text-ink-700"
                                @change="pickPhoto"
                            />
                            <button
                                v-if="photoPreview"
                                type="button"
                                class="text-body-sm font-semibold text-destructive hover:underline"
                                @click="dropPhoto"
                            >
                                Hapus foto
                            </button>
                        </div>
                        <p
                            v-if="form.errors.photo"
                            class="mt-1 text-body-sm break-words text-destructive"
                        >
                            {{ form.errors.photo }}
                        </p>
                    </div>

                    <label
                        class="flex items-center gap-2 text-body-sm text-ink-700 sm:col-span-2"
                    >
                        <input
                            v-model="form.active"
                            type="checkbox"
                            class="size-4 rounded border-line-300 text-brand-600 focus:ring-brand-500"
                        />
                        Tampilkan pada halaman struktur publik
                    </label>
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="modal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="save"
                    >
                        {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
