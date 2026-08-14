<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, PenLine } from '@lucide/vue';
import { ref } from 'vue';
import ReasonModal from '@/components/sid/ReasonModal.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SubmissionPanel from '@/components/sid/SubmissionPanel.vue';
import type { StaffSubmission, VillageIdentity } from '@/types/sid';

const props = defineProps<{
    submission: StaffSubmission;
    preview: string;
    village: VillageIdentity;
    minReason: number;
}>();

const base = `/validation/${props.submission.ticket_no}`;
const modal = ref<'send-back' | 'reject' | 'approve' | null>(null);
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

/*
 * signing.
 *
 * kept apart from `act` because this one must not close its dialog on finish: a
 * wrong password has to leave the officer on the same box with the error shown,
 * not dismiss the whole thing and leave them wondering whether the letter went
 * out. only a genuine success closes it.
 */
const signPassword = ref('');
const signError = ref('');

function closeSignature(): void {
    modal.value = null;
    signPassword.value = '';
    signError.value = '';
}

function submitSignature(): void {
    if (signPassword.value.length === 0) {
        return;
    }

    processing.value = true;
    signError.value = '';

    router.post(
        `${base}/approve`,
        { password: signPassword.value },
        {
            preserveScroll: true,
            onError: (errors) => {
                signError.value =
                    errors.password ??
                    'Surat tidak dapat ditandatangani. Coba lagi.';
            },
            onSuccess: () => closeSignature(),
            onFinish: () => (processing.value = false),
        },
    );
}
</script>

<template>
    <Head :title="`Tanda tangan ${submission.ticket_no}`" />

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <Link
                href="/validation"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 hover:underline"
            >
                <ArrowLeft :size="15" :stroke-width="1.5" aria-hidden="true" />
                Antrean tanda tangan
            </Link>

            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-h2 text-ink-900">{{ submission.type }}</h1>
                    <p class="mt-1 text-body text-ink-500 tabular">
                        {{ submission.ticket_no }}
                    </p>
                </div>
                <StatusChip
                    :label="submission.status_label"
                    :tone="submission.tone"
                    :icon="submission.icon"
                />
            </div>
        </div>

        <!-- Letter preview: exactly what will be signed (F-08.4) -->
        <section class="rounded-card border border-line-200 bg-white p-6">
            <h2 class="text-h4 text-ink-900">Pratinjau surat</h2>
            <p class="mt-1 text-body-sm text-ink-500">
                Periksa isi surat di bawah ini sebelum menandatangani. Nomor
                surat akan diterbitkan saat Anda menyetujui.
            </p>

            <div
                class="mt-4 rounded-md border border-line-200 bg-surface-50 p-5"
            >
                <div class="mb-4 border-b border-line-300 pb-3 text-center">
                    <p class="text-body-sm font-semibold uppercase">
                        Pemerintah Kampung {{ village.village_name }}
                    </p>
                    <p class="text-body font-bold uppercase">
                        {{ submission.type }}
                    </p>
                </div>
                <div
                    class="mx-auto measure text-justify text-body-sm leading-relaxed whitespace-pre-line text-ink-700"
                >
                    {{ preview }}
                </div>
            </div>
        </section>

        <SubmissionPanel :submission="submission" />

        <!-- Validator actions -->
        <div
            class="sticky bottom-4 rounded-card border border-line-200 bg-white p-4 shadow-md"
        >
            <p class="text-label text-ink-500 uppercase">Tindakan pejabat</p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    :disabled="processing"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-cta-600 px-6 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper disabled:opacity-60"
                    @click="modal = 'approve'"
                >
                    <PenLine
                        :size="18"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    Setujui & tanda tangani
                </button>

                <button
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50"
                    @click="modal = 'send-back'"
                >
                    Kembalikan ke operator
                </button>

                <button
                    type="button"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-destructive hover:bg-state-reject-bg"
                    @click="modal = 'reject'"
                >
                    Tolak
                </button>
            </div>
        </div>
    </div>

    <!-- Confirm signing (no reason required) -->
    <Teleport to="body">
        <div
            v-if="modal === 'approve'"
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="closeSignature"
        >
            <div
                class="max-h-[calc(100dvh-2rem)] w-full max-w-sm overflow-y-auto rounded-card border border-line-200 bg-white p-5 shadow-md sm:p-6"
            >
                <h2 class="text-h3 text-ink-900">Tandatangani surat</h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Nomor surat resmi akan diterbitkan dan surat dapat langsung
                    diunduh warga. Surat yang sudah terbit tidak dapat diubah.
                </p>

                <!-- the password is the signature.
                     an electronic letter is bound to a credential held by the
                     named signer, not to a drawn mark, so this is the step that
                     makes the document theirs. it also stops an unattended
                     office session from issuing a letter over the head of the
                     village. -->
                <div class="mt-4">
                    <label
                        for="sign-password"
                        class="block text-label text-ink-700 uppercase"
                    >
                        Kata sandi Anda
                        <span class="text-destructive">*</span>
                    </label>
                    <input
                        id="sign-password"
                        ref="passwordField"
                        v-model="signPassword"
                        type="password"
                        autocomplete="current-password"
                        class="mt-1.5 h-12 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        @keydown.enter="submitSignature"
                    />
                    <p
                        v-if="signError"
                        class="mt-1 text-body-sm break-words text-destructive"
                    >
                        {{ signError }}
                    </p>
                    <p class="mt-2 text-xs break-words text-ink-500">
                        Dengan memasukkan kata sandi, Anda menandatangani surat
                        ini secara elektronik. Nama dan jabatan Anda akan
                        tercetak di bawah tanda tangan.
                    </p>
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="closeSignature"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="processing || signPassword.length === 0"
                        class="inline-flex h-11 items-center gap-2 rounded-md bg-cta-600 px-5 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper disabled:opacity-60"
                        @click="submitSignature"
                    >
                        <PenLine
                            :size="17"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                        Tandatangani surat
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <ReasonModal
        :open="modal === 'send-back'"
        title="Kembalikan ke operator"
        description="Jelaskan apa yang perlu diperiksa ulang oleh operator."
        label="Catatan"
        button="Kembalikan"
        variant="review"
        :min-length="minReason"
        :processing="processing"
        @close="modal = null"
        @submit="(reason) => act(`${base}/send-back`, { reason })"
    />

    <ReasonModal
        :open="modal === 'reject'"
        title="Tolak pengajuan"
        description="Pengajuan yang ditolak tidak dapat dilanjutkan. Alasan disampaikan kepada warga."
        label="Alasan penolakan"
        button="Tolak pengajuan"
        variant="reject"
        :min-length="minReason"
        :processing="processing"
        @close="modal = null"
        @submit="(reason) => act(`${base}/reject`, { reason })"
    />
</template>
