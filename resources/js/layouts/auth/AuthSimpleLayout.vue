<script setup lang="ts">
/**
 * shell for every authentication screen: sign in, password reset, e-mail
 * verification, two-factor challenge.
 *
 * it carries the village identity rather than the framework's default branding,
 * so signing in reads as part of the portal and not a separate application.
 */
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import BrandMark from '@/components/sid/BrandMark.vue';
import type { VillageIdentity } from '@/types/sid';

defineProps<{
    title?: string;
    description?: string;
}>();

const village = computed(
    () => usePage().props.village as VillageIdentity | undefined,
);
</script>

<template>
    <div
        class="relative isolate flex min-h-svh flex-col items-center justify-center overflow-hidden bg-brand-900 px-4 py-12"
    >
        <!-- layered backdrop, back to front: a photograph of biatan ilir under a
             slow ken-burns pan, a teal scrim that keeps it subdued and holds the
             text contrast, two blurred glows drifting at different speeds, and
             the village motif on top. it is decorative only, so it is hidden from
             assistive technology and every layer stops moving when the viewer
             prefers reduced motion. -->
        <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
            <img
                src="/images/static/backgrounds/pemapak-bg.webp"
                alt=""
                draggable="false"
                decoding="async"
                fetchpriority="high"
                class="absolute inset-0 size-full auth-photo object-cover opacity-60 select-none"
            />

            <!-- scrim. the gradient is strong at the top and bottom, where the
                 "kembali" link and the office note sit in light text and need a
                 dark backing for contrast, and eases off through the middle so
                 the photograph reads clearly around the white card. the card
                 itself is opaque, so what shows behind it never affects the form. -->
            <div
                class="absolute inset-0 bg-gradient-to-b from-brand-900/90 via-brand-900/40 to-brand-900/90"
            />

            <div
                class="absolute -top-1/4 -left-1/4 size-[70vmax] auth-glow rounded-full bg-brand-500/20 blur-3xl"
            />
            <div
                class="absolute -right-1/4 -bottom-1/3 size-[60vmax] auth-glow-slow rounded-full bg-cta-600/15 blur-3xl"
            />
            <div class="absolute inset-0 bg-motif opacity-[0.06]" />
        </div>

        <div class="relative w-full max-w-md">
            <!-- the two lines of light text outside the card sit directly on the
                 photo. the scrim keeps them readable, but a soft shadow makes it
                 certain over any pixel — the top link can fall over a bright
                 patch of water — without darkening the backdrop further. -->
            <Link
                href="/"
                class="mb-8 inline-flex min-h-6 items-center gap-1.5 py-1 text-body-sm font-medium text-brand-100 [text-shadow:0_1px_3px_rgb(0_0_0/0.5)] hover:text-paper"
            >
                <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
                Kembali ke portal kampung
            </Link>

            <div
                class="rounded-card border border-white/10 bg-white p-6 shadow-md sm:p-8"
            >
                <div class="flex flex-col items-center text-center">
                    <BrandMark :size="56" />
                    <p class="mt-3 text-label text-ink-500 uppercase">
                        Kampung {{ village?.village_name ?? 'Biatan Ilir' }}
                    </p>
                    <h1 v-if="title" class="mt-2 text-h3 text-ink-900">
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-1.5 text-body-sm text-ink-500"
                    >
                        {{ description }}
                    </p>
                </div>

                <div class="mt-7">
                    <slot />
                </div>
            </div>

            <!-- there is no self-service password reset, so the recovery path
                 has to be stated here: it runs through the office counter. -->
            <p
                class="mt-6 text-center text-body-sm text-brand-100 [text-shadow:0_1px_3px_rgb(0_0_0/0.5)]"
            >
                Akun dibuat oleh kantor kampung. Hubungi petugas bila Anda belum
                memilikinya atau lupa kata sandi.
            </p>
        </div>
    </div>
</template>
