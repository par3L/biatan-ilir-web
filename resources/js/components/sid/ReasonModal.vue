<script setup lang="ts">
/**
 * Reusable confirmation dialog that collects a mandatory reason.
 *
 * Rejections and revision requests must always carry a reason of a minimum
 * length (SRS BR-09); this dialog enforces that on the client before the server
 * checks it again.
 */
import { ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        label?: string;
        placeholder?: string;
        button?: string;
        variant?: 'reject' | 'review' | 'brand';
        minLength?: number;
        required?: boolean;
        processing?: boolean;
        error?: string;
    }>(),
    {
        label: 'Alasan',
        button: 'Kirim',
        variant: 'reject',
        minLength: 20,
        required: true,
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'submit', reason: string): void;
}>();

const reason = ref('');

watch(
    () => props.open,
    (open) => {
        if (open) {
            reason.value = '';
        }
    },
);

const BUTTON_STYLES: Record<string, string> = {
    reject: 'bg-destructive text-white hover:bg-destructive/90',
    review: 'bg-cta-600 text-cta-ink hover:bg-cta-700 hover:text-paper',
    brand: 'bg-brand-600 text-paper hover:bg-brand-700',
};

function submit(): void {
    if (props.required && reason.value.trim().length < props.minLength) {
        return;
    }

    emit('submit', reason.value.trim());
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-end justify-center bg-brand-900/40 p-4 sm:items-center"
            role="dialog"
            aria-modal="true"
            @click.self="emit('close')"
        >
            <div
                class="w-full max-w-md rounded-card border border-line-200 bg-white p-6 shadow-md"
            >
                <h2 class="text-h3 text-ink-900">{{ title }}</h2>
                <p v-if="description" class="mt-1.5 text-body-sm text-ink-500">
                    {{ description }}
                </p>

                <div class="mt-4">
                    <label
                        for="reason-modal"
                        class="block text-label text-ink-700 uppercase"
                    >
                        {{ label }}
                        <span v-if="required" class="text-destructive">*</span>
                    </label>
                    <textarea
                        id="reason-modal"
                        v-model="reason"
                        rows="4"
                        :placeholder="placeholder"
                        class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                    />
                    <p
                        class="mt-1 flex justify-between text-body-sm text-ink-400"
                    >
                        <span v-if="error" class="text-destructive">{{
                            error
                        }}</span>
                        <span v-else-if="required"
                            >Minimal {{ minLength }} karakter</span
                        >
                        <span class="tabular">{{ reason.trim().length }}</span>
                    </p>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-ink-700 hover:bg-surface-50"
                        @click="emit('close')"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="
                            processing ||
                            (required && reason.trim().length < minLength)
                        "
                        class="inline-flex h-11 items-center rounded-md px-5 font-semibold transition-colors duration-150 disabled:opacity-50"
                        :class="BUTTON_STYLES[variant]"
                        @click="submit"
                    >
                        {{ button }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
