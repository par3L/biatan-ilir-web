<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Clock } from '@lucide/vue';
import { ref } from 'vue';
import ReasonModal from '@/components/sid/ReasonModal.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SubmissionPanel from '@/components/sid/SubmissionPanel.vue';
import type { StaffSubmission } from '@/types/sid';

/** an office that can sign, and who currently holds it. */
type SignerOption = {
    value: string;
    label: string;
    holder: string | null;
    default: boolean;
};

const props = defineProps<{
    submission: StaffSubmission;
    canVerify: boolean;
    minReason: number;
    signerOptions: SignerOption[];
}>();

const base = `/staff/queue/${props.submission.ticket_no}`;
const modal = ref<'revision' | 'reject' | null>(null);
const processing = ref(false);

/*
 * choosing who signs.
 *
 * the letter type names a default office, but the operator makes the call: a
 * kepala kampung away at the kecamatan cannot sign, and the sekretaris signs in
 * their place. whichever office is picked is the one whose desk the request
 * appears on, and whose name and title end up under the signature.
 */
const forwardModal = ref(false);
const forwardTo = ref(
    props.signerOptions.find((option) => option.default)?.value ??
        props.signerOptions[0]?.value ??
        '',
);
const forwardNote = ref('');

function submitForward(): void {
    act(`${base}/forward`, {
        position: forwardTo.value,
        ...(forwardNote.value.trim() ? { note: forwardNote.value.trim() } : {}),
    });
    forwardModal.value = false;
}

function act(url: string, data: Record<string, string> = {}): void {
    processing.value = true;
    router.post(url, data, {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            modal.value = null;
        },
    });
}
</script>

<template>
    <Head :title="`Verifikasi ${submission.ticket_no}`" />

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <Link
                href="/staff/queue"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Antrean verifikasi
            </Link>

            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-h2 text-ink-900">{{ submission.type }}</h1>
                    <p class="mt-1 text-body text-ink-500 tabular">
                        {{ submission.ticket_no }} · {{ submission.channel }}
                        <span v-if="submission.submitted">
                            · diajukan {{ submission.submitted }}</span
                        >
                    </p>
                </div>
                <StatusChip
                    :label="submission.status_label"
                    :tone="submission.tone"
                    :icon="submission.icon"
                />
            </div>

            <div
                v-if="submission.overdue"
                class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-state-reject-bg px-3 py-1 text-body-sm font-semibold text-state-reject-fg"
            >
                <Clock :size="14" :stroke-width="2" aria-hidden="true" />
                Melewati batas waktu layanan ({{ submission.estimated_days }}
                hari kerja)
            </div>
        </div>

        <SubmissionPanel :submission="submission" />

        <!-- Operator actions -->
        <div
            v-if="canVerify"
            class="sticky bottom-4 rounded-card border border-line-200 bg-white p-4 shadow-md"
        >
            <p class="text-label text-ink-500 uppercase">Tindakan operator</p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    v-if="submission.can.start"
                    type="button"
                    :disabled="processing"
                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                    @click="act(`${base}/start`)"
                >
                    Mulai periksa
                </button>

                <button
                    v-if="submission.can.forward"
                    type="button"
                    :disabled="
                        processing || submission.missing_requirements.length > 0
                    "
                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"
                    :title="
                        submission.missing_requirements.length
                            ? 'Masih ada berkas wajib yang belum lengkap'
                            : undefined
                    "
                    @click="forwardModal = true"
                >
                    Teruskan untuk ditandatangani
                </button>

                <button
                    v-if="submission.can.revision"
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-cta-600 px-5 font-semibold text-cta-700 hover:bg-cta-50"
                    @click="modal = 'revision'"
                >
                    Minta perbaikan
                </button>

                <button
                    v-if="submission.can.reject"
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-destructive hover:bg-state-reject-bg"
                    @click="modal = 'reject'"
                >
                    Tolak
                </button>
            </div>

            <p
                v-if="
                    submission.status === 'verifying_documents' &&
                    submission.missing_requirements.length
                "
                class="mt-2 text-body-sm text-state-review-fg"
            >
                Belum lengkap: {{ submission.missing_requirements.join(', ') }}
            </p>
        </div>
    </div>

    <ReasonModal
        :open="modal === 'revision'"
        title="Minta perbaikan berkas"
        description="Jelaskan berkas mana yang perlu diperbaiki. Warga akan mengunggah ulang tanpa mengisi formulir dari awal."
        label="Catatan perbaikan"
        placeholder="Contoh: Foto Kartu Keluarga buram, mohon unggah ulang dengan pencahayaan cukup."
        button="Kirim permintaan"
        variant="review"
        :min-length="minReason"
        :processing="processing"
        @close="modal = null"
        @submit="(reason) => act(`${base}/revision`, { reason })"
    />

    <ReasonModal
        :open="modal === 'reject'"
        title="Tolak pengajuan"
        description="Pengajuan yang ditolak tidak dapat dilanjutkan. Alasan akan disampaikan kepada warga."
        label="Alasan penolakan"
        button="Tolak pengajuan"
        variant="reject"
        :min-length="minReason"
        :processing="processing"
        @close="modal = null"
        @submit="(reason) => act(`${base}/reject`, { reason })"
    />

    <!-- choose the signing office.
         the request lands on that office's desk and nobody else's, and the
         name and title printed under the signature follow the same choice. -->
    <Teleport to="body">
        <div
            v-if="forwardModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="forward-title"
            @click.self="forwardModal = false"
            @keydown.esc="forwardModal = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 id="forward-title" class="text-h3 text-ink-900">
                    Teruskan untuk ditandatangani
                </h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Pilih pejabat yang akan menandatangani. Surat hanya muncul
                    pada dasbor pejabat yang dipilih, dan nama serta jabatannya
                    yang akan tercetak di bawah tanda tangan.
                </p>

                <fieldset class="mt-4">
                    <legend class="sr-only">Pejabat penanda tangan</legend>

                    <label
                        v-for="option in signerOptions"
                        :key="option.value"
                        class="mt-2 flex cursor-pointer items-start gap-3 rounded-md border p-3 transition-colors duration-150 first:mt-0"
                        :class="
                            forwardTo === option.value
                                ? 'border-brand-600 bg-brand-50'
                                : 'border-line-300 hover:border-brand-500'
                        "
                    >
                        <input
                            v-model="forwardTo"
                            type="radio"
                            name="signer"
                            :value="option.value"
                            class="mt-1 size-4 shrink-0 accent-brand-600"
                        />
                        <span class="min-w-0">
                            <span
                                class="block text-body-sm font-semibold break-words text-ink-900"
                            >
                                {{ option.label }}
                            </span>
                            <span
                                v-if="option.holder"
                                class="block text-body-sm break-words text-ink-500"
                            >
                                {{ option.holder }}
                            </span>
                            <span
                                v-if="option.default"
                                class="mt-1 inline-block rounded-full bg-surface-100 px-2 py-0.5 text-xs text-ink-600"
                            >
                                Penanda tangan baku untuk surat ini
                            </span>
                        </span>
                    </label>
                </fieldset>

                <div class="mt-4">
                    <label
                        for="forward-note"
                        class="block text-label text-ink-700 uppercase"
                    >
                        Catatan untuk pejabat (opsional)
                    </label>
                    <textarea
                        id="forward-note"
                        v-model="forwardNote"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body focus:border-brand-500 focus:outline-none"
                        placeholder="Contoh: berkas lengkap, mohon segera ditandatangani."
                    />
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="forwardModal = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="processing || !forwardTo"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                        @click="submitForward"
                    >
                        Teruskan
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
