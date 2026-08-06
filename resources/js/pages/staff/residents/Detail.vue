<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Tone } from '@/types/sid';

type Resident = {
    id: number;
    name: string;
    nik: string;
    birth_place: string | null;
    birth_date: string | null;
    age: number | null;
    gender: string;
    religion: string | null;
    education: string | null;
    occupation: string | null;
    marital_status: string | null;
    family_relationship: string | null;
    nationality: string;
    address: string | null;
    hamlet: string | null;
    rt: string | null;
    residency_status: string;
    family_card_no: string | null;
    has_account: boolean;
    account_email: string | null;
};

const props = defineProps<{
    resident: Resident;
    family: {
        id: number;
        name: string;
        nik: string;
        relationship: string | null;
        age: number | null;
    }[];
    history: {
        ticket_no: string;
        type: string;
        status_label: string;
        tone: Tone;
        icon: string;
        date: string | null;
    }[];
}>();

const confirmDelete = ref(false);
const deleteReason = ref('');

function remove(): void {
    if (deleteReason.value.trim().length < 10) {
        return;
    }

    router.delete(`/staff/residents/${props.resident.id}`, {
        data: { reason: deleteReason.value.trim() },
        onFinish: () => (confirmDelete.value = false),
    });
}

const bio: { label: string; value: string | number | null }[] = [
    { label: 'NIK', value: props.resident.nik },
    { label: 'Nomor KK', value: props.resident.family_card_no },
    {
        label: 'Tempat, tanggal lahir',
        value:
            [props.resident.birth_place, props.resident.birth_date]
                .filter(Boolean)
                .join(', ') || null,
    },
    {
        label: 'Usia',
        value:
            props.resident.age !== null ? `${props.resident.age} tahun` : null,
    },
    { label: 'Jenis kelamin', value: props.resident.gender },
    { label: 'Agama', value: props.resident.religion },
    { label: 'Pendidikan', value: props.resident.education },
    { label: 'Pekerjaan', value: props.resident.occupation },
    { label: 'Status perkawinan', value: props.resident.marital_status },
    { label: 'Hubungan keluarga', value: props.resident.family_relationship },
    { label: 'Kewarganegaraan', value: props.resident.nationality },
    { label: 'Status penduduk', value: props.resident.residency_status },
];
</script>

<template>
    <Head :title="resident.name" />

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <Link
                href="/staff/residents"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Data warga
            </Link>

            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-h2 text-ink-900">{{ resident.name }}</h1>
                    <p class="mt-1 text-body text-ink-500">
                        {{ resident.hamlet }} {{ resident.rt }}
                        <span v-if="resident.has_account">
                            · memiliki akun ({{ resident.account_email }})</span
                        >
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="`/staff/residents/${resident.id}/edit`"
                        class="inline-flex h-11 items-center gap-2 rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                    >
                        <Pencil
                            :size="16"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                        Ubah
                    </Link>
                    <button
                        type="button"
                        class="inline-flex size-11 items-center justify-center rounded-md border border-line-300 text-destructive hover:bg-state-reject-bg"
                        @click="confirmDelete = true"
                    >
                        <span class="sr-only">Hapus data</span>
                        <Trash2
                            :size="18"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </button>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div class="space-y-6">
                <!-- Biodata: full NIK is visible here, and this view is logged. -->
                <section
                    class="rounded-card border border-line-200 bg-white p-6"
                >
                    <h2 class="text-h4 text-ink-900">Data pribadi</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div v-for="item in bio" :key="item.label">
                            <dt class="text-label text-ink-500 uppercase">
                                {{ item.label }}
                            </dt>
                            <dd class="mt-0.5 text-body text-ink-900 tabular">
                                {{ item.value ?? '—' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-label text-ink-500 uppercase">
                                Alamat
                            </dt>
                            <dd class="mt-0.5 text-body text-ink-900">
                                {{
                                    [
                                        resident.address,
                                        resident.rt,
                                        resident.hamlet,
                                    ]
                                        .filter(Boolean)
                                        .join(', ') || '—'
                                }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Service history -->
                <section
                    class="rounded-card border border-line-200 bg-white p-6"
                >
                    <h2 class="text-h4 text-ink-900">Riwayat layanan</h2>
                    <ul
                        v-if="history.length"
                        class="mt-4 divide-y divide-line-200"
                    >
                        <li
                            v-for="item in history"
                            :key="item.ticket_no"
                            class="flex items-center gap-3 py-3"
                        >
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-body-sm font-medium text-ink-900"
                                >
                                    {{ item.type }}
                                </p>
                                <p class="text-xs text-ink-500 tabular">
                                    {{ item.ticket_no }} · {{ item.date }}
                                </p>
                            </div>
                            <StatusChip
                                :label="item.status_label"
                                :tone="item.tone"
                                :icon="item.icon"
                                size="sm"
                            />
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-body-sm text-ink-500">
                        Belum pernah mengajukan surat.
                    </p>
                </section>
            </div>

            <!-- Family -->
            <aside>
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Anggota keluarga</h2>
                    <ul v-if="family.length" class="mt-4 space-y-3">
                        <li v-for="member in family" :key="member.id">
                            <Link
                                :href="`/staff/residents/${member.id}`"
                                class="block rounded-md p-2 hover:bg-surface-50"
                            >
                                <p
                                    class="text-body-sm font-medium text-ink-900"
                                >
                                    {{ member.name }}
                                </p>
                                <p class="text-xs text-ink-500 tabular">
                                    {{ member.relationship ?? '—' }}
                                    <span v-if="member.age !== null">
                                        · {{ member.age }} th</span
                                    >
                                </p>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-body-sm text-ink-500">
                        Tidak ada anggota keluarga terdata.
                    </p>
                </div>
            </aside>
        </div>
    </div>

    <!-- Delete confirmation with mandatory reason -->
    <Teleport to="body">
        <div
            v-if="confirmDelete"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="confirmDelete = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Hapus data warga?</h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Data tidak dihapus permanen, hanya dinonaktifkan dari
                    daftar. Sebutkan alasannya untuk dicatat pada log audit.
                </p>
                <div class="mt-4">
                    <label
                        for="delete-reason"
                        class="block text-label text-ink-700 uppercase"
                    >
                        Alasan <span class="text-destructive">*</span>
                    </label>
                    <textarea
                        id="delete-reason"
                        v-model="deleteReason"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body focus:border-brand-500 focus:outline-none"
                        placeholder="Contoh: data ganda, sudah pindah ke luar kampung"
                    />
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="confirmDelete = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="deleteReason.trim().length < 10"
                        class="inline-flex h-11 items-center rounded-md bg-destructive px-5 font-semibold text-white hover:bg-destructive/90 disabled:opacity-50"
                        @click="remove"
                    >
                        Hapus data
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
