<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    FileSearch,
    FileText,
    Printer,
    TriangleAlert,
    X,
} from '@lucide/vue';
import { ref } from 'vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import Timeline from '@/components/sid/Timeline.vue';
import type { SubmissionDetail } from '@/types/sid';

const props = defineProps<{ submission: SubmissionDetail }>();

const confirmCancel = ref(false);

function cancel(): void {
    router.post(
        `/submissions/${props.submission.ticket_no}/cancel`,
        {},
        {
            preserveScroll: true,
            onFinish: () => (confirmCancel.value = false),
        },
    );
}

const cancellable = ['submitted', 'draft'];
const draftContinuable = ['draft', 'needs_revision'];
</script>

<template>
    <Head :title="`Pengajuan ${submission.ticket_no}`" />

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <Link
                href="/submissions"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Pengajuan saya
            </Link>

            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-h2 text-ink-900">{{ submission.type }}</h1>
                    <p class="mt-1 text-body text-ink-500 tabular">
                        Nomor tiket: {{ submission.ticket_no }}
                    </p>
                </div>
                <StatusChip
                    :label="submission.status_label"
                    :tone="submission.tone"
                    :icon="submission.icon"
                />
            </div>
        </div>

        <!-- Current-status explainer -->
        <div class="rounded-card border border-line-200 bg-surface-50 p-4">
            <p class="text-body text-ink-700">
                {{ submission.status_description }}
            </p>
        </div>

        <!-- Needs-fix note -->
        <div
            v-if="
                submission.operator_note &&
                submission.status === 'needs_revision'
            "
            class="flex items-start gap-3 rounded-card border border-state-review-fg/25 bg-state-review-bg p-4"
        >
            <TriangleAlert
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-state-review-fg"
                aria-hidden="true"
            />
            <div>
                <p class="text-body font-semibold text-ink-900">
                    Perlu perbaikan
                </p>
                <p class="mt-1 text-body-sm text-ink-700">
                    {{ submission.operator_note }}
                </p>
                <Link
                    :href="`/submissions/${submission.ticket_no}/edit`"
                    class="mt-3 inline-flex h-11 items-center rounded-md bg-cta-600 px-4 text-body-sm font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper sm:h-10"
                >
                    Perbaiki & unggah ulang
                </Link>
            </div>
        </div>

        <!-- Rejection reason -->
        <div
            v-if="submission.rejection_reason"
            class="flex items-start gap-3 rounded-card border border-state-reject-fg/25 bg-state-reject-bg p-4"
        >
            <X
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-state-reject-fg"
                aria-hidden="true"
            />
            <div>
                <p class="text-body font-semibold text-ink-900">
                    Alasan penolakan
                </p>
                <p class="mt-1 text-body-sm text-ink-700">
                    {{ submission.rejection_reason }}
                </p>
            </div>
        </div>

        <!-- Issued letter -->
        <div
            v-if="submission.document"
            class="flex flex-wrap items-center gap-4 rounded-card border border-state-valid-fg/25 bg-state-valid-bg p-5"
        >
            <div class="flex-1">
                <p class="text-body font-semibold text-ink-900">
                    Surat sudah terbit
                </p>
                <p class="mt-1 text-body-sm text-ink-700 tabular">
                    Nomor {{ submission.document.letter_no }} · terbit
                    {{ submission.document.issued_date }}
                </p>
            </div>
            <a
                :href="`/submissions/${submission.ticket_no}/letter`"
                target="_blank"
                rel="noopener"
                class="inline-flex h-11 items-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
            >
                <Printer :size="18" :stroke-width="1.5" aria-hidden="true" />
                Unduh surat
            </a>
        </div>

        <!-- Preview before signing. offered from the moment a draft exists right
             up until the letter is issued, so the applicant can check their own
             data against what the office will sign. once it is issued the block
             above takes over with the real document, and a request that was
             refused or withdrawn has no letter coming to preview. -->
        <div
            v-if="!submission.document && !submission.final"
            class="flex flex-wrap items-center gap-4 rounded-card border border-line-200 bg-surface-50 p-5"
        >
            <div class="min-w-0 flex-1">
                <p class="text-body font-semibold text-ink-900">
                    Lihat pratinjau surat
                </p>
                <p class="mt-1 text-body-sm text-ink-700">
                    Periksa bagaimana surat Anda akan tampak sebelum
                    ditandatangani pejabat kampung.
                </p>
            </div>
            <a
                :href="`/submissions/${submission.ticket_no}/preview`"
                target="_blank"
                rel="noopener"
                class="inline-flex h-11 items-center gap-2 rounded-md border border-line-300 bg-white px-5 font-semibold text-brand-700 hover:bg-brand-50"
            >
                <FileSearch :size="18" :stroke-width="1.5" aria-hidden="true" />
                Pratinjau surat
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="min-w-0 space-y-6">
                <!-- Form answers -->
                <section
                    class="rounded-card border border-line-200 bg-white p-6"
                >
                    <h2 class="text-h4 text-ink-900">Rincian pengajuan</h2>
                    <dl class="mt-4 divide-y divide-line-200">
                        <div class="flex flex-wrap justify-between gap-2 py-3">
                            <dt class="text-body-sm text-ink-500">Keperluan</dt>
                            <dd class="text-body font-medium text-ink-900">
                                {{ submission.purpose }}
                            </dd>
                        </div>
                        <div
                            v-for="field in submission.fields"
                            :key="field.label"
                            class="flex flex-wrap justify-between gap-2 py-3"
                        >
                            <dt class="text-body-sm text-ink-500">
                                {{ field.label }}
                            </dt>
                            <dd class="text-body font-medium text-ink-900">
                                {{ field.value || '—' }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Attachments -->
                <section
                    class="rounded-card border border-line-200 bg-white p-6"
                >
                    <h2 class="text-h4 text-ink-900">Berkas persyaratan</h2>
                    <ul
                        v-if="submission.attachments.length"
                        class="mt-4 space-y-2"
                    >
                        <li
                            v-for="file in submission.attachments"
                            :key="file.id"
                            class="flex items-center gap-3 rounded-md border border-line-200 px-3 py-2.5"
                        >
                            <FileText
                                :size="18"
                                :stroke-width="1.5"
                                class="shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-body-sm font-medium text-ink-900"
                                >
                                    {{ file.requirement ?? file.name }}
                                </p>
                                <p class="text-xs text-ink-500">
                                    {{ file.name }} · {{ file.size }}
                                </p>
                            </div>
                            <StatusChip
                                :label="file.status_label"
                                :tone="file.tone"
                                size="sm"
                            />
                            <a
                                :href="`/attachments/${file.id}`"
                                target="_blank"
                                rel="noopener"
                                class="text-body-sm font-semibold text-brand-600 hover:underline"
                            >
                                Lihat
                            </a>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-body-sm text-ink-500">
                        Belum ada berkas yang diunggah.
                    </p>
                </section>

                <!-- Actions -->
                <div class="flex flex-wrap gap-3">
                    <Link
                        v-if="draftContinuable.includes(submission.status)"
                        :href="`/submissions/${submission.ticket_no}/edit`"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                    >
                        {{
                            submission.status === 'draft'
                                ? 'Lanjutkan draf'
                                : 'Perbaiki berkas'
                        }}
                    </Link>
                    <button
                        v-if="cancellable.includes(submission.status)"
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-destructive hover:bg-state-reject-bg"
                        @click="confirmCancel = true"
                    >
                        Batalkan pengajuan
                    </button>
                </div>
            </div>

            <!-- Timeline -->
            <aside class="min-w-0 lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <h2 class="text-h4 text-ink-900">Riwayat proses</h2>
                    <div class="mt-5">
                        <Timeline
                            v-if="submission.history?.length"
                            :history="submission.history"
                        />
                        <p v-else class="text-body-sm text-ink-500">
                            Belum ada aktivitas.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <!-- Cancel confirmation -->
    <Teleport to="body">
        <div
            v-if="confirmCancel"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="confirmCancel = false"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-sm overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Batalkan pengajuan?</h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Pengajuan yang dibatalkan tidak dapat dilanjutkan. Anda
                    dapat mengajukan surat baru kapan saja.
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="confirmCancel = false"
                    >
                        Tidak
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md bg-destructive px-5 font-semibold text-white hover:bg-destructive/90"
                        @click="cancel"
                    >
                        Ya, batalkan
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
