<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Clock } from '@lucide/vue';
import { ref } from 'vue';
import ReasonModal from '@/components/sid/ReasonModal.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SubmissionPanel from '@/components/sid/SubmissionPanel.vue';
import type { StaffSubmission } from '@/types/sid';

const props = defineProps<{
    submission: StaffSubmission;
    canVerify: boolean;
    minReason: number;
}>();

const base = `/staff/queue/${props.submission.ticket_no}`;
const modal = ref<'revision' | 'reject' | null>(null);
const processing = ref(false);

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
                    v-if="submission.status === 'submitted'"
                    type="button"
                    :disabled="processing"
                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                    @click="act(`${base}/start`)"
                >
                    Mulai periksa
                </button>

                <button
                    v-if="submission.status === 'verifying_documents'"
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
                    @click="act(`${base}/forward`)"
                >
                    Teruskan untuk ditandatangani
                </button>

                <button
                    v-if="
                        ['verifying_documents', 'submitted'].includes(
                            submission.status,
                        )
                    "
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-cta-600 px-5 font-semibold text-cta-700 hover:bg-cta-50"
                    @click="modal = 'revision'"
                >
                    Minta perbaikan
                </button>

                <button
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
</template>
