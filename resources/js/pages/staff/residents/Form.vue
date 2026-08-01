<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

const props = defineProps<{
    resident: (Record<string, string | number | null> & { id: number }) | null;
    choices: Record<string, string[]>;
}>();

const editing = props.resident !== null;

const form = useForm({
    nik: (props.resident?.nik as string) ?? '',
    name: (props.resident?.name as string) ?? '',
    family_card_no: (props.resident?.family_card_no as string) ?? '',
    birth_place: (props.resident?.birth_place as string) ?? '',
    birth_date: (props.resident?.birth_date as string) ?? '',
    gender: (props.resident?.gender as string) ?? 'L',
    religion: (props.resident?.religion as string) ?? '',
    education: (props.resident?.education as string) ?? '',
    occupation: (props.resident?.occupation as string) ?? '',
    marital_status: (props.resident?.marital_status as string) ?? '',
    family_relationship: (props.resident?.family_relationship as string) ?? '',
    nationality: (props.resident?.nationality as string) ?? 'WNI',
    address: (props.resident?.address as string) ?? '',
    hamlet: (props.resident?.hamlet as string) ?? '',
    rt: (props.resident?.rt as string) ?? '',
    residency_status: (props.resident?.residency_status as string) ?? 'tetap',
});

function save(): void {
    if (editing) {
        form.patch(`/staff/residents/${props.resident!.id}`);
    } else {
        form.post('/staff/residents');
    }
}
</script>

<template>
    <Head :title="editing ? 'Ubah Data Warga' : 'Tambah Warga'" />

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <Link
                href="/staff/residents"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Data warga
            </Link>
            <DashboardHeader
                :title="editing ? 'Ubah data warga' : 'Tambah data warga'"
                class="mt-3"
            />
        </div>

        <form class="space-y-6" @submit.prevent="save">
            <div class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Identitas</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            for="nik"
                            class="block text-label text-ink-700 uppercase"
                            >NIK <span class="text-destructive">*</span></label
                        >
                        <input
                            id="nik"
                            v-model="form.nik"
                            type="text"
                            inputmode="numeric"
                            maxlength="16"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.nik"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.nik }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="family_card_no"
                            class="block text-label text-ink-700 uppercase"
                            >Nomor KK</label
                        >
                        <input
                            id="family_card_no"
                            v-model="form.family_card_no"
                            type="text"
                            inputmode="numeric"
                            maxlength="16"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.family_card_no"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.family_card_no }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <label
                            for="name"
                            class="block text-label text-ink-700 uppercase"
                            >Nama lengkap
                            <span class="text-destructive">*</span></label
                        >
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="birth_place"
                            class="block text-label text-ink-700 uppercase"
                            >Tempat lahir</label
                        >
                        <input
                            id="birth_place"
                            v-model="form.birth_place"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            for="birth_date"
                            class="block text-label text-ink-700 uppercase"
                            >Tanggal lahir</label
                        >
                        <input
                            id="birth_date"
                            v-model="form.birth_date"
                            type="date"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            for="gender"
                            class="block text-label text-ink-700 uppercase"
                            >Jenis kelamin
                            <span class="text-destructive">*</span></label
                        >
                        <select
                            id="gender"
                            v-model="form.gender"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label
                            for="religion"
                            class="block text-label text-ink-700 uppercase"
                            >Agama</label
                        >
                        <select
                            id="religion"
                            v-model="form.religion"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">—</option>
                            <option
                                v-for="a in choices.religion"
                                :key="a"
                                :value="a"
                            >
                                {{ a }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Sosial & alamat</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            for="education"
                            class="block text-label text-ink-700 uppercase"
                            >Pendidikan</label
                        >
                        <select
                            id="education"
                            v-model="form.education"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">—</option>
                            <option
                                v-for="p in choices.education"
                                :key="p"
                                :value="p"
                            >
                                {{ p }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            for="occupation"
                            class="block text-label text-ink-700 uppercase"
                            >Pekerjaan</label
                        >
                        <select
                            id="occupation"
                            v-model="form.occupation"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">—</option>
                            <option
                                v-for="p in choices.occupation"
                                :key="p"
                                :value="p"
                            >
                                {{ p }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            for="marital_status"
                            class="block text-label text-ink-700 uppercase"
                            >Status perkawinan</label
                        >
                        <select
                            id="marital_status"
                            v-model="form.marital_status"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">—</option>
                            <option
                                v-for="s in choices.marital_status"
                                :key="s"
                                :value="s"
                            >
                                {{ s }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            for="family_relationship"
                            class="block text-label text-ink-700 uppercase"
                            >Hubungan keluarga</label
                        >
                        <select
                            id="family_relationship"
                            v-model="form.family_relationship"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="">—</option>
                            <option
                                v-for="h in choices.family_relationship"
                                :key="h"
                                :value="h"
                            >
                                {{ h }}
                            </option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label
                            for="address"
                            class="block text-label text-ink-700 uppercase"
                            >Alamat</label
                        >
                        <input
                            id="address"
                            v-model="form.address"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            for="hamlet"
                            class="block text-label text-ink-700 uppercase"
                            >Dusun
                            <span class="text-destructive">*</span></label
                        >
                        <select
                            id="hamlet"
                            v-model="form.hamlet"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option value="" disabled>Pilih dusun</option>
                            <option
                                v-for="d in choices.hamlet"
                                :key="d"
                                :value="d"
                            >
                                {{ d }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.hamlet"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.hamlet }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="rt"
                            class="block text-label text-ink-700 uppercase"
                            >RT</label
                        >
                        <input
                            id="rt"
                            v-model="form.rt"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            for="residency_status"
                            class="block text-label text-ink-700 uppercase"
                            >Status penduduk
                            <span class="text-destructive">*</span></label
                        >
                        <select
                            id="residency_status"
                            v-model="form.residency_status"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body focus:border-brand-500 focus:outline-none"
                        >
                            <option
                                v-for="s in choices.residency_status"
                                :key="s"
                                :value="s"
                            >
                                {{ s }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/staff/residents"
                    class="inline-flex h-12 items-center rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-12 items-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                >
                    {{ editing ? 'Simpan perubahan' : 'Simpan data warga' }}
                </button>
            </div>
        </form>
    </div>
</template>
