<script setup lang="ts">
/**
 * sign-in screen for warga and staff alike.
 *
 * deliberately the only way in: no passkey button and no e-mail-based recovery.
 * a village account is issued at the office to a resident whose data is already
 * in the register, and many of them have no e-mail address on file at all, so a
 * second sign-in method would be one more thing to explain at the counter and
 * one more surface to secure for no gain.
 *
 * one field carries both identifiers. warga type the nik from their ktp; staff
 * and officials type the username the office issued them. the two shapes cannot
 * collide (a nik is sixteen digits, a username starts with a letter), so the
 * server classifies the input rather than guessing — see
 * FortifyServiceProvider::configureAuthentication().
 *
 * the form posts through fortify, so the wiring stays the framework's; only the
 * presentation is the village's.
 */
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

defineOptions({
    layout: {
        title: 'Masuk ke akun Anda',
        description: 'Gunakan NIK dan kata sandi Anda.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        class="mb-5 rounded-md border border-state-valid-fg/25 bg-state-valid-bg px-4 py-3 text-body-sm text-state-valid-fg"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="space-y-5"
    >
        <div>
            <label
                for="login"
                class="block text-body-sm font-medium text-ink-800"
            >
                NIK
            </label>
            <!-- no inputmode/maxlength: restricting the field to digits would
                 make a staff username impossible to type. -->
            <input
                id="login"
                type="text"
                name="login"
                required
                autofocus
                :tabindex="1"
                autocomplete="username"
                spellcheck="false"
                autocapitalize="none"
                placeholder="16 digit NIK pada KTP Anda"
                class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
            />
            <InputError :message="errors.login" />
            <p class="mt-1.5 text-body-sm text-ink-500">
                Petugas dan pejabat kampung: masukkan nama pengguna Anda.
            </p>
        </div>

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
                :tabindex="2"
                autocomplete="current-password"
                placeholder="Kata sandi"
                class="mt-1.5"
            />
            <InputError :message="errors.password" />
        </div>

        <label
            class="flex items-center gap-2.5 text-body-sm text-ink-700"
            for="remember"
        >
            <input
                id="remember"
                type="checkbox"
                name="remember"
                :tabindex="3"
                class="size-4 rounded border-line-300 text-brand-600 focus:ring-brand-500"
            />
            Ingat saya di perangkat ini
        </label>

        <button
            type="submit"
            :tabindex="4"
            :disabled="processing"
            data-test="login-button"
            class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
        >
            <Spinner v-if="processing" />
            Masuk
        </button>
    </Form>
</template>
