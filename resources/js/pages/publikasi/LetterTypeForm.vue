<script setup lang="ts">
/**
 * create / edit a letter service (srs f-02).
 *
 * one form covers the three things that make up a service: how it is described
 * in the public catalogue, the documents a citizen must attach, and the
 * questions the request form asks. they are edited together because changing one
 * without the others leaves the service inconsistent — a question with no
 * matching requirement, or a requirement the operator has no field to check.
 */
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

type Requirement = { name: string; note: string | null; required: boolean };
type Field = {
    key: string;
    label: string;
    type: string;
    required: boolean;
    hint: string | null;
    options: string;
};
type LetterTypeEdit = {
    id: number;
    code: string;
    slug: string;
    name: string;
    description: string | null;
    legal_basis: string | null;
    classification_code: string | null;
    estimated_days: number;
    fee: number;
    responsible_unit: string | null;
    signer_position: string | null;
    icon: string | null;
    body_template: string | null;
    active: boolean;
    sort_order: number;
    requirements: Requirement[];
    fields: Field[];
};

const props = defineProps<{
    letterType: LetterTypeEdit | null;
    options: {
        fieldTypes: { value: string; label: string }[];
        signerPositions: { value: string; label: string }[];
    };
}>();

const isEdit = props.letterType !== null;

const form = useForm({
    code: props.letterType?.code ?? '',
    slug: props.letterType?.slug ?? '',
    name: props.letterType?.name ?? '',
    description: props.letterType?.description ?? '',
    legal_basis: props.letterType?.legal_basis ?? '',
    classification_code: props.letterType?.classification_code ?? '',
    estimated_days: props.letterType?.estimated_days ?? 1,
    fee: props.letterType?.fee ?? 0,
    responsible_unit: props.letterType?.responsible_unit ?? '',
    signer_position:
        props.letterType?.signer_position ??
        props.options.signerPositions[0]?.value ??
        '',
    icon: props.letterType?.icon ?? '',
    body_template: props.letterType?.body_template ?? '',
    active: props.letterType?.active ?? true,
    sort_order: props.letterType?.sort_order ?? 0,
    requirements: (props.letterType?.requirements ?? []).map((r) => ({
        ...r,
        note: r.note ?? '',
    })),
    fields: (props.letterType?.fields ?? []).map((f) => ({
        ...f,
        hint: f.hint ?? '',
    })),
});

function submit(): void {
    if (isEdit) {
        form.patch(`/publikasi/letter-types/${props.letterType!.id}`);

        return;
    }

    form.post('/publikasi/letter-types');
}
</script>

<template>
    <Head :title="isEdit ? 'Sunting Jenis Surat' : 'Tambah Jenis Surat'" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Link
            href="/publikasi/letter-types"
            class="inline-flex items-center gap-1.5 text-body-sm font-medium text-ink-500 hover:text-brand-700"
        >
            <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
            Kembali ke katalog layanan
        </Link>

        <DashboardHeader
            :title="isEdit ? 'Sunting jenis surat' : 'Tambah jenis surat'"
            description="Jenis surat yang disembunyikan tidak tampil di portal dan tidak dapat diajukan warga."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <!-- Catalogue entry -->
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Keterangan layanan</h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="code"
                            >Kode surat</label
                        >
                        <input
                            id="code"
                            v-model="form.code"
                            type="text"
                            placeholder="mis. SKD"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                        />
                        <InputError :message="form.errors.code" />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="sort"
                            >Urutan tampil</label
                        >
                        <input
                            id="sort"
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                        />
                        <InputError :message="form.errors.sort_order" />
                    </div>
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="name"
                        >Nama surat</label
                    >
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="slug"
                    >
                        Slug URL
                        <span class="text-ink-400"
                            >(opsional, dibuat dari nama)</span
                        >
                    </label>
                    <input
                        id="slug"
                        v-model="form.slug"
                        type="text"
                        placeholder="surat-keterangan-domisili"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                    />
                    <InputError :message="form.errors.slug" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="description"
                        >Penjelasan untuk warga</label
                    >
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="days"
                            >Estimasi hari kerja</label
                        >
                        <input
                            id="days"
                            v-model.number="form.estimated_days"
                            type="number"
                            min="0"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                        />
                        <InputError :message="form.errors.estimated_days" />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="fee"
                        >
                            Biaya (Rp)
                            <span class="text-ink-400">(0 = gratis)</span>
                        </label>
                        <input
                            id="fee"
                            v-model.number="form.fee"
                            type="number"
                            min="0"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                        />
                        <InputError :message="form.errors.fee" />
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="signer"
                            >Ditandatangani oleh</label
                        >
                        <select
                            id="signer"
                            v-model="form.signer_position"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body"
                        >
                            <option
                                v-for="p in options.signerPositions"
                                :key="p.value"
                                :value="p.value"
                            >
                                {{ p.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.signer_position" />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="unit"
                        >
                            Unit penanggung jawab
                            <span class="text-ink-400">(opsional)</span>
                        </label>
                        <input
                            id="unit"
                            v-model="form.responsible_unit"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="legal"
                        >
                            Dasar hukum
                            <span class="text-ink-400">(opsional)</span>
                        </label>
                        <input
                            id="legal"
                            v-model="form.legal_basis"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm"
                        />
                        <InputError :message="form.errors.legal_basis" />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="klas"
                        >
                            Kode klasifikasi
                            <span class="text-ink-400">(opsional)</span>
                        </label>
                        <input
                            id="klas"
                            v-model="form.classification_code"
                            type="text"
                            placeholder="mis. 470"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm tabular"
                        />
                    </div>
                </div>

                <label
                    class="flex items-center gap-2.5 text-body-sm text-ink-700"
                >
                    <input
                        v-model="form.active"
                        type="checkbox"
                        class="size-4 rounded border-line-300 text-brand-600 focus:ring-brand-500"
                    />
                    Tampilkan layanan ini di portal
                </label>
            </div>

            <!-- Requirements -->
            <div
                class="space-y-4 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-h4 text-ink-900">Berkas persyaratan</h2>
                        <p class="mt-1 text-body-sm text-ink-500">
                            Dokumen yang harus diunggah warga dan diperiksa
                            operator.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-9"
                        @click="
                            form.requirements.push({
                                name: '',
                                note: '',
                                required: true,
                            })
                        "
                    >
                        <Plus :size="16" :stroke-width="2" aria-hidden="true" />
                        Tambah berkas
                    </button>
                </div>

                <div v-if="form.requirements.length" class="space-y-3">
                    <div
                        v-for="(req, index) in form.requirements"
                        :key="index"
                        class="rounded-md border border-line-200 p-3"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                v-model="req.name"
                                type="text"
                                placeholder="Nama berkas, mis. Fotokopi KTP"
                                class="h-11 w-full min-w-0 rounded-md border border-line-300 px-3 text-body-sm sm:h-10 sm:flex-1"
                            />
                            <button
                                type="button"
                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                                @click="form.requirements.splice(index, 1)"
                            >
                                <X
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus berkas</span>
                            </button>
                        </div>
                        <input
                            v-model="req.note"
                            type="text"
                            placeholder="Keterangan tambahan (opsional)"
                            class="mt-2 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                        />
                        <label
                            class="mt-2 flex items-center gap-2.5 text-body-sm text-ink-700"
                        >
                            <input
                                v-model="req.required"
                                type="checkbox"
                                class="size-4 rounded border-line-300 text-brand-600 focus:ring-brand-500"
                            />
                            Wajib diunggah
                        </label>
                    </div>
                </div>
                <p v-else class="text-body-sm text-ink-500">
                    Belum ada berkas persyaratan.
                </p>
            </div>

            <!-- Form questions -->
            <div
                class="space-y-4 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-h4 text-ink-900">
                            Pertanyaan formulir
                        </h2>
                        <p class="mt-1 text-body-sm text-ink-500">
                            Isian yang diminta saat warga mengajukan surat ini.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-9"
                        @click="
                            form.fields.push({
                                key: '',
                                label: '',
                                type: 'text',
                                required: true,
                                hint: '',
                                options: '',
                            })
                        "
                    >
                        <Plus :size="16" :stroke-width="2" aria-hidden="true" />
                        Tambah pertanyaan
                    </button>
                </div>

                <div v-if="form.fields.length" class="space-y-3">
                    <div
                        v-for="(field, index) in form.fields"
                        :key="index"
                        class="rounded-md border border-line-200 p-3"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                v-model="field.label"
                                type="text"
                                placeholder="Pertanyaan, mis. Keperluan"
                                class="h-11 w-full min-w-0 rounded-md border border-line-300 px-3 text-body-sm sm:h-10 sm:flex-1"
                            />
                            <button
                                type="button"
                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                                @click="form.fields.splice(index, 1)"
                            >
                                <X
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus pertanyaan</span>
                            </button>
                        </div>

                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <input
                                v-model="field.key"
                                type="text"
                                placeholder="kunci_kolom"
                                class="h-11 w-full rounded-md border border-line-300 px-3 text-body-sm tabular sm:h-10"
                            />
                            <select
                                v-model="field.type"
                                class="h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body-sm sm:h-10"
                            >
                                <option
                                    v-for="t in options.fieldTypes"
                                    :key="t.value"
                                    :value="t.value"
                                >
                                    {{ t.label }}
                                </option>
                            </select>
                        </div>

                        <input
                            v-model="field.hint"
                            type="text"
                            placeholder="Petunjuk pengisian (opsional)"
                            class="mt-2 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                        />
                        <input
                            v-if="field.type === 'select'"
                            v-model="field.options"
                            type="text"
                            placeholder="Pilihan dipisahkan koma, mis. Belum kawin, Kawin"
                            class="mt-2 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                        />

                        <label
                            class="mt-2 flex items-center gap-2.5 text-body-sm text-ink-700"
                        >
                            <input
                                v-model="field.required"
                                type="checkbox"
                                class="size-4 rounded border-line-300 text-brand-600 focus:ring-brand-500"
                            />
                            Wajib diisi
                        </label>

                        <InputError
                            :message="form.errors[`fields.${index}.key`]"
                        />
                    </div>
                </div>
                <p v-else class="text-body-sm text-ink-500">
                    Belum ada pertanyaan tambahan.
                </p>
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <Link
                    href="/publikasi/letter-types"
                    class="inline-flex h-12 w-full items-center justify-center rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50 sm:w-auto"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-12 w-full items-center justify-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60 sm:w-auto"
                >
                    {{ isEdit ? 'Simpan perubahan' : 'Tambah jenis surat' }}
                </button>
            </div>
        </form>
    </div>
</template>
