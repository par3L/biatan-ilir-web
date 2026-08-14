<script setup lang="ts">
/**
 * the multi-step request form (srs f-04.2, §4 stepper).
 *
 * step 1 collects the answers, step 2 the attachments, step 3 is a final
 * review before submitting. a persistent stepper shows where the citizen is,
 * and the draft is saved server-side between steps.
 */
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    CircleAlert,
    Info,
    Send,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import FileUploader from '@/components/sid/FileUploader.vue';
import type { LetterTypeForm, SubmissionDetail } from '@/types/sid';

const props = defineProps<{
    type: LetterTypeForm;
    submission: SubmissionDetail | null;
    prefill: Record<string, string>;
    applicant: {
        name: string;
        nik: string;
        address: string | null;
        // the remaining identity the letter states, resolved from the register
        birth_place_date: string | null;
        gender: string | null;
        religion: string | null;
        marital_status: string | null;
        occupation: string | null;
        linked: boolean;
        active: boolean;
    };
}>();

const STEPS = ['Isi data', 'Unggah berkas', 'Kirim'];
// if a draft already exists, the citizen is here to attach files, so open on
// the second step.
const step = ref(props.submission ? 1 : 0);

const initialValues: Record<string, string> = {};

for (const field of props.type.fields) {
    initialValues[field.key] =
        props.submission?.form_data?.[field.key] ??
        props.prefill[field.key] ??
        '';
}

const form = useForm({
    purpose: props.submission?.purpose ?? '',
    form_data: initialValues,
});

const ticketNo = computed(() => props.submission?.ticket_no ?? null);

const attachmentByRequirement = computed(() => {
    const map = new Map<number, SubmissionDetail['attachments'][number]>();

    for (const item of props.submission?.attachments ?? []) {
        if (item.requirement_id != null) {
            map.set(item.requirement_id, item);
        }
    }

    return map;
});

const requiredComplete = computed(() =>
    props.type.requirements
        .filter((r) => r.required)
        .every((r) => attachmentByRequirement.value.has(r.id)),
);

function saveData(): void {
    if (ticketNo.value) {
        form.patch(`/submissions/${ticketNo.value}`, {
            preserveScroll: true,
            onSuccess: () => (step.value = 1),
        });
    } else {
        form.post(`/submissions/${props.type.slug}`, {
            // on success the controller redirects to the edit route with the
            // new ticket, which lands on step 2.
        });
    }
}

function submit(): void {
    if (!ticketNo.value) {
        return;
    }

    router.post(
        `/submissions/${ticketNo.value}/submit`,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="`Ajukan ${type.name}`" />

    <div class="mx-auto max-w-3xl space-y-8">
        <div>
            <Link
                href="/submissions/new"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Katalog layanan
            </Link>
            <DashboardHeader
                :title="type.name"
                :description="type.description"
                class="mt-3"
            />
        </div>

        <!-- Account not yet verified -->
        <div
            v-if="!applicant.active"
            class="flex items-start gap-3 rounded-card border border-state-review-fg/25 bg-state-review-bg p-4"
        >
            <CircleAlert
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-state-review-fg"
                aria-hidden="true"
            />
            <div class="text-body-sm text-ink-700">
                <p class="font-semibold text-ink-900">
                    Akun Anda belum diverifikasi
                </p>
                <p class="mt-1">
                    Anda tetap dapat menyiapkan draf ini, tetapi belum dapat
                    mengirimkannya sampai operator kampung memverifikasi akun
                    Anda.
                </p>
            </div>
        </div>

        <!-- Stepper -->
        <ol class="flex items-center gap-2" aria-label="Langkah pengajuan">
            <li
                v-for="(name, index) in STEPS"
                :key="name"
                class="flex flex-1 items-center gap-2"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full text-body-sm font-semibold transition-colors duration-150"
                    :class="
                        index < step
                            ? 'bg-brand-600 text-paper'
                            : index === step
                              ? 'bg-brand-600 text-paper ring-4 ring-brand-100'
                              : 'bg-surface-100 text-ink-400'
                    "
                >
                    <Check
                        v-if="index < step"
                        :size="16"
                        :stroke-width="2.5"
                        aria-hidden="true"
                    />
                    <span v-else>{{ index + 1 }}</span>
                </span>
                <span
                    class="hidden text-body-sm font-medium sm:block"
                    :class="index === step ? 'text-ink-900' : 'text-ink-500'"
                >
                    {{ name }}
                </span>
                <span
                    v-if="index < STEPS.length - 1"
                    class="h-px flex-1 bg-line-200"
                    aria-hidden="true"
                />
            </li>
        </ol>

        <!-- Applicant identity.
             read-only on purpose: these values are taken straight from the
             population register and are what the letter will state, so the
             applicant checks them here rather than retyping them. corrections
             go through the office, which is the only place they can be made
             authoritatively. -->
        <div class="rounded-card border border-line-200 bg-surface-50 p-4">
            <p class="text-label text-ink-500 uppercase">
                Data pemohon — diambil otomatis dari data kependudukan
            </p>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-body-sm sm:grid-cols-2">
                <div class="flex flex-wrap gap-x-1.5">
                    <dt class="text-ink-500">Nama:</dt>
                    <dd class="font-medium text-ink-900">
                        {{ applicant.name }}
                    </dd>
                </div>
                <div class="flex flex-wrap gap-x-1.5 tabular">
                    <dt class="text-ink-500">NIK:</dt>
                    <dd class="font-medium text-ink-900">
                        {{ applicant.nik }}
                    </dd>
                </div>
                <div
                    v-if="applicant.birth_place_date"
                    class="flex flex-wrap gap-x-1.5"
                >
                    <dt class="text-ink-500">Tempat/tanggal lahir:</dt>
                    <dd class="text-ink-900">
                        {{ applicant.birth_place_date }}
                    </dd>
                </div>
                <div v-if="applicant.gender" class="flex flex-wrap gap-x-1.5">
                    <dt class="text-ink-500">Jenis kelamin:</dt>
                    <dd class="text-ink-900">{{ applicant.gender }}</dd>
                </div>
                <div v-if="applicant.religion" class="flex flex-wrap gap-x-1.5">
                    <dt class="text-ink-500">Agama:</dt>
                    <dd class="text-ink-900">{{ applicant.religion }}</dd>
                </div>
                <div
                    v-if="applicant.marital_status"
                    class="flex flex-wrap gap-x-1.5"
                >
                    <dt class="text-ink-500">Status perkawinan:</dt>
                    <dd class="text-ink-900">{{ applicant.marital_status }}</dd>
                </div>
                <div
                    v-if="applicant.occupation"
                    class="flex flex-wrap gap-x-1.5"
                >
                    <dt class="text-ink-500">Pekerjaan:</dt>
                    <dd class="text-ink-900">{{ applicant.occupation }}</dd>
                </div>
                <div
                    v-if="applicant.address"
                    class="flex flex-wrap gap-x-1.5 sm:col-span-2"
                >
                    <dt class="text-ink-500">Alamat:</dt>
                    <dd class="text-ink-900">{{ applicant.address }}</dd>
                </div>
            </dl>
            <p v-if="applicant.linked" class="mt-3 text-body-sm text-ink-500">
                Anda tidak perlu mengisi ulang data di atas. Bila ada yang
                keliru, hubungi kantor kampung untuk memperbaiki data
                kependudukan Anda.
            </p>
            <p v-else class="mt-2 text-body-sm text-state-review-fg">
                Data Anda belum tertaut ke basis data kependudukan. Operator
                akan melengkapinya saat verifikasi.
            </p>
        </div>

        <!-- Step 1: form -->
        <form v-show="step === 0" class="space-y-6" @submit.prevent="saveData">
            <div class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Isian surat</h2>

                <div class="mt-5 space-y-5">
                    <div v-for="field in type.fields" :key="field.key">
                        <label
                            :for="field.key"
                            class="block text-label text-ink-700 uppercase"
                        >
                            {{ field.label }}
                            <span v-if="field.required" class="text-destructive"
                                >*</span
                            >
                        </label>
                        <p
                            v-if="field.hint"
                            class="mt-0.5 text-body-sm text-ink-500"
                        >
                            {{ field.hint }}
                        </p>

                        <textarea
                            v-if="field.type === 'textarea'"
                            :id="field.key"
                            v-model="form.form_data[field.key]"
                            rows="3"
                            class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />
                        <select
                            v-else-if="field.type === 'select'"
                            :id="field.key"
                            v-model="form.form_data[field.key]"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        >
                            <option value="" disabled>Pilih salah satu</option>
                            <option
                                v-for="option in field.options ?? []"
                                :key="option"
                                :value="option"
                            >
                                {{ option }}
                            </option>
                        </select>
                        <input
                            v-else
                            :id="field.key"
                            v-model="form.form_data[field.key]"
                            :type="field.type"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />

                        <p
                            v-if="form.errors[`form_data.${field.key}`]"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors[`form_data.${field.key}`] }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purpose"
                            class="block text-label text-ink-700 uppercase"
                        >
                            Keperluan surat
                            <span class="text-destructive">*</span>
                        </label>
                        <p class="mt-0.5 text-body-sm text-ink-500">
                            Untuk apa surat ini Anda gunakan?
                        </p>
                        <input
                            id="purpose"
                            v-model="form.purpose"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.purpose"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.purpose }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-12 items-center gap-2 rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                >
                    Simpan & lanjut
                    <ArrowRight
                        :size="18"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </form>

        <!-- Step 2: attachments -->
        <div v-show="step === 1" class="space-y-6">
            <div class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Berkas persyaratan</h2>
                <p class="mt-1 text-body-sm text-ink-500">
                    Unggah berkas berikut. Draf tersimpan otomatis, sehingga
                    Anda dapat melanjutkan lain waktu.
                </p>

                <div class="mt-5 space-y-3">
                    <FileUploader
                        v-for="requirement in type.requirements"
                        :key="requirement.id"
                        :ticket-no="ticketNo ?? ''"
                        :requirement="requirement"
                        :attachment="
                            attachmentByRequirement.get(requirement.id) ?? null
                        "
                        :locked="false"
                    />
                </div>
            </div>

            <div class="flex justify-between">
                <button
                    type="button"
                    class="inline-flex h-12 items-center gap-2 rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50"
                    @click="step = 0"
                >
                    <ArrowLeft
                        :size="18"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Kembali
                </button>
                <button
                    type="button"
                    class="inline-flex h-12 items-center gap-2 rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700"
                    @click="step = 2"
                >
                    Lanjut ke ringkasan
                    <ArrowRight
                        :size="18"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </div>

        <!-- Step 3: review & submit -->
        <div v-show="step === 2" class="space-y-6">
            <div class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">
                    Periksa kembali sebelum mengirim
                </h2>

                <dl class="mt-5 divide-y divide-line-200">
                    <div
                        v-for="field in type.fields"
                        :key="field.key"
                        class="flex flex-wrap justify-between gap-2 py-3"
                    >
                        <dt class="text-body-sm text-ink-500">
                            {{ field.label }}
                        </dt>
                        <dd class="text-body font-medium text-ink-900">
                            {{ form.form_data[field.key] || '—' }}
                        </dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 py-3">
                        <dt class="text-body-sm text-ink-500">Keperluan</dt>
                        <dd class="text-body font-medium text-ink-900">
                            {{ form.purpose || '—' }}
                        </dd>
                    </div>
                </dl>

                <div
                    v-if="!requiredComplete"
                    class="mt-5 flex items-start gap-3 rounded-md bg-state-review-bg p-4 text-body-sm text-state-review-fg"
                >
                    <Info
                        :size="18"
                        :stroke-width="1.5"
                        class="mt-0.5 shrink-0"
                        aria-hidden="true"
                    />
                    Masih ada berkas persyaratan wajib yang belum diunggah.
                    Lengkapi pada langkah sebelumnya sebelum mengirim.
                </div>
            </div>

            <div class="flex flex-wrap justify-between gap-3">
                <button
                    type="button"
                    class="inline-flex h-12 items-center gap-2 rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50"
                    @click="step = 1"
                >
                    <ArrowLeft
                        :size="18"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Kembali
                </button>

                <button
                    type="button"
                    :disabled="!requiredComplete || !applicant.active"
                    class="inline-flex h-12 items-center gap-2 rounded-md bg-cta-600 px-6 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper disabled:cursor-not-allowed disabled:opacity-50"
                    @click="submit"
                >
                    <Send :size="18" :stroke-width="1.5" aria-hidden="true" />
                    Kirim pengajuan
                </button>
            </div>

            <p class="text-center text-body-sm text-ink-500">
                Draf tersimpan otomatis. Anda dapat menutup halaman ini dan
                melanjutkan dari
                <Link
                    href="/submissions"
                    class="font-semibold text-brand-600 hover:underline"
                    >Pengajuan saya</Link
                >.
            </p>
        </div>
    </div>
</template>
