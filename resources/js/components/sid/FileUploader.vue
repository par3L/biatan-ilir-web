<script setup lang="ts">
/**
 * single-requirement uploader with client-side image compression.
 *
 * photos of documents from a phone camera are often several megabytes; on a
 * slow rural connection that is painful and wasteful, so images are downscaled
 * and re-encoded before upload (srs f-05.2, nf-23). PDFs are sent as-is.
 */
import { router } from '@inertiajs/vue3';
import { FileText, Trash2, TriangleAlert, Upload } from '@lucide/vue';
import { ref } from 'vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Attachment, DocumentRequirement } from '@/types/sid';

const props = defineProps<{
    ticketNo: string;
    requirement: DocumentRequirement;
    attachment: Attachment | null;
    locked: boolean;
}>();

const MAX_BYTES = 5 * 1024 * 1024;
const MAX_EDGE = 1600; // longest edge after compression

const processing = ref(false);
const error = ref<string | null>(null);
const input = ref<HTMLInputElement | null>(null);

async function pick(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    error.value = null;

    let toUpload: File | Blob = file;

    if (file.type.startsWith('image/')) {
        try {
            toUpload = await compress(file);
        } catch {
            toUpload = file; // fall back to the original on any failure
        }
    }

    if (toUpload.size > MAX_BYTES) {
        error.value =
            'Ukuran berkas masih di atas 5 MB. Coba foto ulang dengan resolusi lebih kecil.';

        return;
    }

    upload(toUpload, file.name);
}

function upload(file: File | Blob, name: string): void {
    processing.value = true;

    router.post(
        `/submissions/${props.ticketNo}/attachments`,
        {
            file: new File([file], name, { type: file.type }),
            requirement_id: props.requirement.id,
        },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => {
                error.value = errors.file ?? 'Berkas gagal diunggah.';
            },
            onFinish: () => {
                processing.value = false;

                if (input.value) {
                    input.value.value = '';
                }
            },
        },
    );
}

function remove(): void {
    if (!props.attachment) {
        return;
    }

    router.delete(`/attachments/${props.attachment.id}`, {
        preserveScroll: true,
    });
}

/** downscale and re-encode an image to keep uploads within the quota. */
function compress(file: File): Promise<Blob> {
    return new Promise((resolve, reject) => {
        const image = new Image();
        const url = URL.createObjectURL(file);

        image.onload = () => {
            URL.revokeObjectURL(url);

            const scale = Math.min(
                1,
                MAX_EDGE / Math.max(image.width, image.height),
            );
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);

            const ctx = canvas.getContext('2d');

            if (!ctx) {
                reject(new Error('no-canvas'));

                return;
            }

            ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(
                (blob) => (blob ? resolve(blob) : reject(new Error('no-blob'))),
                'image/jpeg',
                0.82,
            );
        };

        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('load-failed'));
        };

        image.src = url;
    });
}
</script>

<template>
    <div class="rounded-card border border-line-200 bg-white p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p
                    class="flex flex-wrap items-center gap-2 text-body font-medium text-ink-900"
                >
                    {{ requirement.name }}
                    <span
                        v-if="!requirement.required"
                        class="rounded-full bg-surface-100 px-2 py-0.5 text-xs font-semibold text-ink-500"
                    >
                        Opsional
                    </span>
                </p>
                <p
                    v-if="requirement.note"
                    class="mt-0.5 text-body-sm text-ink-500"
                >
                    {{ requirement.note }}
                </p>
            </div>

            <StatusChip
                v-if="attachment"
                :label="attachment.status_label"
                :tone="attachment.tone"
                size="sm"
            />
        </div>

        <!-- Uploaded state -->
        <div
            v-if="attachment"
            class="mt-3 flex items-center gap-3 rounded-md border border-line-200 bg-surface-50 px-3 py-2.5"
        >
            <FileText
                :size="18"
                :stroke-width="1.5"
                class="shrink-0 text-brand-600"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
                <p class="truncate text-body-sm font-medium text-ink-900">
                    {{ attachment.name }}
                </p>
                <p class="text-xs text-ink-500">{{ attachment.size }}</p>
            </div>
            <a
                :href="`/attachments/${attachment.id}`"
                target="_blank"
                rel="noopener"
                class="text-body-sm font-semibold text-brand-600 hover:underline"
            >
                Lihat
            </a>
            <button
                v-if="!locked"
                type="button"
                class="inline-flex size-11 items-center justify-center rounded-md text-ink-500 hover:bg-state-reject-bg hover:text-state-reject-fg sm:size-9"
                @click="remove"
            >
                <span class="sr-only">Hapus berkas</span>
                <Trash2 :size="17" :stroke-width="1.5" aria-hidden="true" />
            </button>
        </div>

        <!-- Rejection note -->
        <p
            v-if="attachment?.note && attachment.tone === 'review'"
            class="mt-2 flex items-start gap-2 rounded-md bg-state-review-bg px-3 py-2 text-body-sm text-state-review-fg"
        >
            <TriangleAlert
                :size="15"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0"
                aria-hidden="true"
            />
            {{ attachment.note }}
        </p>

        <!-- Upload control -->
        <div v-if="!locked" class="mt-3">
            <label
                class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-md border border-line-300 px-4 text-body-sm font-semibold text-brand-700 transition-colors duration-150 hover:bg-brand-50 sm:h-10"
                :class="{ 'pointer-events-none opacity-60': processing }"
            >
                <Upload :size="16" :stroke-width="1.5" aria-hidden="true" />
                {{
                    processing
                        ? 'Mengunggah…'
                        : attachment
                          ? 'Ganti berkas'
                          : 'Unggah berkas'
                }}
                <input
                    ref="input"
                    type="file"
                    accept="image/jpeg,image/png,application/pdf"
                    class="sr-only"
                    @change="pick"
                />
            </label>
            <p class="mt-1.5 text-xs text-ink-400">
                JPG, PNG, atau PDF · maksimal 5 MB · gambar dikompres otomatis
            </p>
        </div>

        <p v-if="error" class="mt-2 text-body-sm text-destructive">
            {{ error }}
        </p>
    </div>
</template>
