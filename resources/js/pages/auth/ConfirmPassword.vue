<script setup lang="ts">
/**
 * re-authentication gate in front of sensitive actions.
 *
 * reached before changing a role, reissuing a staff credential, or managing
 * two-factor — anything where an unattended session or a stolen cookie would
 * otherwise be enough (owasp asvs 4.0 §2.2).
 *
 * password only: passkeys are disabled application-wide, see the note in
 * config/fortify.php.
 */
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'Konfirmasi kata sandi',
        description:
            'Bagian ini memerlukan konfirmasi. Masukkan kembali kata sandi Anda untuk melanjutkan.',
    },
});
</script>

<template>
    <Head title="Konfirmasi kata sandi" />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
        class="space-y-5"
    >
        <div>
            <label
                for="password"
                class="block text-body-sm font-medium text-ink-800"
            >
                Kata sandi
            </label>
            <PasswordInput
                id="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
                placeholder="Kata sandi Anda"
                class="mt-1.5"
            />
            <InputError :message="errors.password" />
        </div>

        <button
            type="submit"
            :disabled="processing"
            data-test="confirm-password-button"
            class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
        >
            <Spinner v-if="processing" />
            Konfirmasi
        </button>
    </Form>
</template>
