<script setup lang="ts">
/**
 * read-only presentation of a request for staff: applicant, form answers,
 * attachments and timeline. the action controls live on the page, so this
 * panel is shared between the operator and validator screens unchanged.
 */
import { Link } from '@inertiajs/vue3';
import { FileText } from '@lucide/vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import Timeline from '@/components/sid/Timeline.vue';
import type { StaffSubmission } from '@/types/sid';

defineProps<{ submission: StaffSubmission }>();
</script>

<template>
    <div class="space-y-6">
        <!-- Applicant -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-h4 text-ink-900">Data pemohon</h2>
                <span
                    v-if="!submission.applicant.linked"
                    class="rounded-full bg-state-review-bg px-2.5 py-1 text-xs font-semibold text-state-review-fg"
                >
                    Belum tertaut ke data warga
                </span>
            </div>

            <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <div>
                    <dt class="text-label text-ink-500 uppercase">Nama</dt>
                    <dd class="mt-0.5 text-body text-ink-900">
                        {{ submission.applicant.name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-label text-ink-500 uppercase">NIK</dt>
                    <dd class="mt-0.5 text-body text-ink-900 tabular">
                        {{ submission.applicant.nik }}
                    </dd>
                </div>
                <div v-if="submission.applicant.birth_place_date">
                    <dt class="text-label text-ink-500 uppercase">
                        Tempat, tanggal lahir
                    </dt>
                    <dd class="mt-0.5 text-body text-ink-900">
                        {{ submission.applicant.birth_place_date }}
                    </dd>
                </div>
                <div v-if="submission.applicant.occupation">
                    <dt class="text-label text-ink-500 uppercase">Pekerjaan</dt>
                    <dd class="mt-0.5 text-body text-ink-900">
                        {{ submission.applicant.occupation }}
                    </dd>
                </div>
                <div v-if="submission.applicant.address" class="sm:col-span-2">
                    <dt class="text-label text-ink-500 uppercase">Alamat</dt>
                    <dd class="mt-0.5 text-body text-ink-900">
                        {{ submission.applicant.address }}
                    </dd>
                </div>
                <div v-if="submission.applicant.contact">
                    <dt class="text-label text-ink-500 uppercase">Kontak</dt>
                    <dd class="mt-0.5 text-body text-ink-900 tabular">
                        {{ submission.applicant.contact }}
                    </dd>
                </div>
                <div v-if="submission.applicant.resident_id">
                    <dt class="text-label text-ink-500 uppercase">&nbsp;</dt>
                    <dd class="mt-0.5">
                        <!-- an inertia page, so it must be a <Link>: a plain
                             anchor reloads the whole app to reach it. -->
                        <Link
                            :href="`/staff/residents/${submission.applicant.resident_id}`"
                            class="text-body-sm font-semibold text-brand-600 hover:underline"
                            prefetch
                        >
                            Buka data kependudukan →
                        </Link>
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Form answers -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <h2 class="text-h4 text-ink-900">Isian pengajuan</h2>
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
                    <dt class="text-body-sm text-ink-500">{{ field.label }}</dt>
                    <dd class="text-body font-medium text-ink-900">
                        {{ field.value || '—' }}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Attachments -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-h4 text-ink-900">Berkas persyaratan</h2>
                <span
                    v-if="submission.missing_requirements.length"
                    class="rounded-full bg-state-review-bg px-2.5 py-1 text-xs font-semibold text-state-review-fg"
                >
                    {{ submission.missing_requirements.length }} berkas wajib
                    belum ada
                </span>
            </div>

            <ul class="mt-4 space-y-2">
                <li
                    v-for="file in submission.attachments"
                    :key="file.id"
                    class="flex flex-wrap items-center gap-3 rounded-md border border-line-200 px-3 py-2.5"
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

            <p
                v-if="!submission.attachments.length"
                class="mt-3 text-body-sm text-ink-500"
            >
                Belum ada berkas.
            </p>
        </section>

        <!-- Timeline -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <h2 class="text-h4 text-ink-900">Riwayat proses</h2>
            <div class="mt-5">
                <Timeline
                    v-if="submission.history.length"
                    :history="submission.history"
                />
                <p v-else class="text-body-sm text-ink-500">
                    Belum ada aktivitas.
                </p>
            </div>
        </section>
    </div>
</template>
