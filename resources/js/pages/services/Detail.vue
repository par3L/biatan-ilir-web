<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    CircleDollarSign,
    Clock,
    FileText,
    Scale,
} from '@lucide/vue';
import { computed } from 'vue';
import Icon from '@/components/sid/Icon.vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import { useSessionStore } from '@/stores/session';

const props = defineProps<{
    service: {
        code: string;
        slug: string;
        name: string;
        description: string;
        legal_basis: string | null;
        estimated_days: number;
        fee: string;
        unit: string | null;
        icon: string;
        requirements: {
            name: string;
            note: string | null;
            required: boolean;
        }[];
        fields: { label: string; required: boolean }[];
    };
}>();

const session = useSessionStore();

// a guest is sent to sign in first; the service they wanted is one click away
// again afterwards.
const applyLink = computed(() =>
    session.isAuthenticated
        ? `/submissions/new/${props.service.slug}`
        : '/login',
);
</script>

<template>
    <Head :title="service.name">
        <meta name="description" :content="service.description" />
    </Head>

    <PageHeading
        :title="service.name"
        :breadcrumbs="[
            { label: 'Layanan E-Surat', href: '/services' },
            { label: service.name },
        ]"
    >
        <p class="mt-4 measure text-body-lg break-words text-paper/85">
            {{ service.description }}
        </p>
    </PageHeading>

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-14">
            <div class="space-y-10">
                <!-- Persyaratan -->
                <section>
                    <h2 class="text-h3 text-ink-900">Persyaratan berkas</h2>
                    <p class="mt-2 text-body-sm text-ink-500">
                        Siapkan berkas berikut dalam bentuk foto (JPG/PNG) atau
                        PDF, maksimal 5 MB per berkas.
                    </p>

                    <ul class="mt-5 space-y-3">
                        <li
                            v-for="(requirement, index) in service.requirements"
                            :key="index"
                            class="flex items-start gap-3 rounded-card border border-line-200 bg-white p-4"
                        >
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                            >
                                <FileText
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                            </span>
                            <div class="flex-1">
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
                        </li>
                    </ul>
                </section>

                <!-- Isian formulir -->
                <section v-if="service.fields.length">
                    <h2 class="text-h3 text-ink-900">
                        Data yang perlu Anda isi
                    </h2>
                    <p class="mt-2 text-body-sm text-ink-500">
                        Data pribadi seperti nama dan NIK akan terisi otomatis
                        dari akun Anda.
                    </p>
                    <ul class="mt-5 grid gap-2 sm:grid-cols-2">
                        <li
                            v-for="(field, index) in service.fields"
                            :key="index"
                            class="flex items-center gap-2 rounded-md bg-surface-50 px-3 py-2.5 text-body-sm text-ink-700"
                        >
                            <BadgeCheck
                                :size="16"
                                :stroke-width="1.5"
                                class="shrink-0 text-brand-600"
                                aria-hidden="true"
                            />
                            {{ field.label }}
                        </li>
                    </ul>
                </section>

                <section
                    v-if="service.legal_basis"
                    class="rounded-card border border-line-200 bg-surface-50 p-5"
                >
                    <div
                        class="flex items-center gap-2 text-label text-ink-500 uppercase"
                    >
                        <Scale
                            :size="15"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                        Dasar hukum
                    </div>
                    <p class="mt-2 text-body-sm text-ink-700">
                        {{ service.legal_basis }}
                    </p>
                </section>
            </div>

            <!-- Ringkasan & CTA -->
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-card border border-line-200 bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-12 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Icon :name="service.icon" :size="24" />
                        </span>
                        <span
                            class="rounded-full bg-surface-100 px-2.5 py-1 text-label text-ink-500 uppercase"
                        >
                            {{ service.code }}
                        </span>
                    </div>

                    <dl class="mt-5 space-y-4">
                        <div class="flex items-center gap-3">
                            <Clock
                                :size="18"
                                :stroke-width="1.5"
                                class="shrink-0 text-ink-400"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Perkiraan waktu
                                </dt>
                                <dd
                                    class="text-body font-semibold text-ink-900"
                                >
                                    {{ service.estimated_days }} hari kerja
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <CircleDollarSign
                                :size="18"
                                :stroke-width="1.5"
                                class="shrink-0 text-ink-400"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Biaya
                                </dt>
                                <dd
                                    class="text-body font-semibold text-state-valid-fg"
                                >
                                    {{ service.fee }}
                                </dd>
                            </div>
                        </div>
                        <div
                            v-if="service.unit"
                            class="flex items-center gap-3"
                        >
                            <BadgeCheck
                                :size="18"
                                :stroke-width="1.5"
                                class="shrink-0 text-ink-400"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-label text-ink-500 uppercase">
                                    Unit penanggung jawab
                                </dt>
                                <dd class="text-body font-medium text-ink-900">
                                    {{ service.unit }}
                                </dd>
                            </div>
                        </div>
                    </dl>

                    <Link
                        :href="applyLink"
                        class="mt-6 inline-flex h-13 w-full items-center justify-center gap-2 rounded-md bg-cta-600 px-6 text-body font-semibold text-cta-ink transition-colors duration-150 hover:bg-cta-700 hover:text-paper"
                    >
                        {{
                            session.isAuthenticated
                                ? 'Ajukan surat ini'
                                : 'Masuk untuk mengajukan'
                        }}
                        <ArrowRight
                            :size="18"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </Link>

                    <!-- accounts are issued by the office, so a visitor without
                         one is pointed to the village office rather than a
                         sign-up form. -->
                    <p
                        v-if="!session.isAuthenticated"
                        class="mt-3 text-center text-body-sm text-ink-500"
                    >
                        Belum punya akun? Hubungi kantor kampung untuk pembuatan
                        akun warga.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</template>
