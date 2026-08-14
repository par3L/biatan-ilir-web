<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Clock, Mail, MapPin, Phone } from '@lucide/vue';
import { computed } from 'vue';
import PageHeading from '@/components/sid/PageHeading.vue';
import type { VillageIdentity } from '@/types/sid';

type Official = {
    id: number;
    name: string;
    position: string;
    supervisor_id: number | null;
    photo: string | null;
    main_duties: string | null;
    term: string | null;
    office_contact: string | null;
    office_email: string | null;
};

const props = defineProps<{
    officials: Official[];
    contact: VillageIdentity;
}>();

const head = computed(
    () => props.officials.find((p) => p.supervisor_id === null) ?? null,
);
const others = computed(() =>
    props.officials.filter((p) => p.supervisor_id !== null),
);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
    website: '', // honeypot
});

function submit(): void {
    form.post('/messages', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Struktur & Kontak" />

    <PageHeading
        title="Struktur pemerintahan & kontak"
        description="Susunan perangkat Kampung Biatan Ilir beserta tugas pokok dan kontak dinas resmi."
        :breadcrumbs="[
            { label: 'Profil Kampung', href: '/profile' },
            { label: 'Struktur & kontak' },
        ]"
    />

    <div
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <!-- Kepala Kampung.

             every text node here carries break-words. the names and job titles
             come from the cms, so their length is whatever the office types —
             "Kepala Urusan Perencanaan dan Keuangan" is a real jabatan, and an
             email address is one unbreakable token. without it a single long
             value sets a floor the card cannot shrink under and the whole page
             scrolls sideways on a phone. -->
        <div v-if="head" class="mx-auto max-w-md">
            <article
                class="rounded-card border border-line-200 bg-white p-6 text-center"
            >
                <img
                    v-if="head.photo"
                    :src="head.photo"
                    alt=""
                    class="mx-auto size-20 rounded-full object-cover"
                />
                <span
                    v-else
                    class="mx-auto flex size-20 items-center justify-center rounded-full bg-brand-900 font-heading text-h3 font-bold text-paper"
                    aria-hidden="true"
                >
                    {{ head.name.charAt(0) }}
                </span>
                <h2 class="mt-4 text-h3 break-words text-ink-900">
                    {{ head.name }}
                </h2>
                <p
                    class="mt-1 text-body font-semibold break-words text-brand-600"
                >
                    {{ head.position }}
                </p>
                <p
                    v-if="head.term"
                    class="mt-1 text-body-sm break-words text-ink-500"
                >
                    Masa jabatan {{ head.term }}
                </p>
                <p
                    v-if="head.main_duties"
                    class="mt-3 text-body-sm break-words text-ink-500"
                >
                    {{ head.main_duties }}
                </p>
            </article>
        </div>

        <!-- Perangkat lain -->
        <div
            v-reveal.stagger
            class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="person in others"
                :key="person.id"
                class="flex gap-4 rounded-card border border-line-200 bg-white p-5"
            >
                <img
                    v-if="person.photo"
                    :src="person.photo"
                    alt=""
                    class="size-12 shrink-0 rounded-full object-cover"
                />
                <span
                    v-else
                    class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-50 font-heading text-body font-bold text-brand-700"
                    aria-hidden="true"
                >
                    {{ person.name.charAt(0) }}
                </span>
                <div class="min-w-0">
                    <h3 class="text-h4 break-words text-ink-900">
                        {{ person.name }}
                    </h3>
                    <p
                        class="text-body-sm font-semibold break-words text-brand-600"
                    >
                        {{ person.position }}
                    </p>
                    <p
                        v-if="person.main_duties"
                        class="mt-2 text-body-sm break-words text-ink-500"
                    >
                        {{ person.main_duties }}
                    </p>
                    <p
                        v-if="person.office_contact || person.office_email"
                        class="mt-2 text-xs break-words text-ink-500"
                    >
                        {{
                            [person.office_contact, person.office_email]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                    </p>
                </div>
            </article>
        </div>

        <!-- Kontak & pesan -->
        <div id="kontak" class="mt-20 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
                <h2 class="text-h2 text-ink-900">Hubungi kami</h2>
                <p class="mt-3 text-body text-ink-500">
                    Seluruh kontak di bawah adalah kontak dinas resmi kantor
                    kampung. Untuk urusan surat, gunakan layanan daring agar
                    prosesnya dapat Anda pantau.
                </p>

                <dl class="mt-8 space-y-5">
                    <div class="flex gap-4">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <MapPin
                                :size="20"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </span>
                        <div>
                            <dt class="text-label text-ink-500 uppercase">
                                Alamat kantor
                            </dt>
                            <dd class="mt-1 text-body text-ink-900">
                                {{ contact.office_address }}
                            </dd>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Phone
                                :size="20"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </span>
                        <div>
                            <dt class="text-label text-ink-500 uppercase">
                                Telepon
                            </dt>
                            <dd class="mt-1 text-body text-ink-900">
                                {{ contact.phone }}
                            </dd>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Mail
                                :size="20"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </span>
                        <div>
                            <dt class="text-label text-ink-500 uppercase">
                                Email
                            </dt>
                            <dd class="mt-1 text-body text-ink-900">
                                {{ contact.email }}
                            </dd>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Clock
                                :size="20"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </span>
                        <div>
                            <dt class="text-label text-ink-500 uppercase">
                                Jam pelayanan
                            </dt>
                            <dd class="mt-1 space-y-0.5 text-body text-ink-900">
                                <p
                                    v-for="slot in contact.service_hours ?? []"
                                    :key="slot.day"
                                >
                                    {{ slot.day }}: {{ slot.hours }}
                                </p>
                            </dd>
                        </div>
                    </div>
                </dl>
            </div>

            <div
                class="rounded-card border border-line-200 bg-surface-50 p-6 sm:p-8"
            >
                <h2 class="text-h3 text-ink-900">
                    Sampaikan pesan atau aspirasi
                </h2>
                <p class="mt-2 text-body-sm text-ink-500">
                    Kami akan memberi Anda nomor tiket agar dapat menanyakan
                    tindak lanjutnya.
                </p>

                <form
                    class="mt-6 space-y-5"
                    novalidate
                    @submit.prevent="submit"
                >
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label
                                for="name"
                                class="block text-label text-ink-700 uppercase"
                            >
                                Nama <span class="text-destructive">*</span>
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                            />
                            <p
                                v-if="form.errors.name"
                                class="mt-1 text-body-sm text-destructive"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>
                        <div>
                            <label
                                for="phone"
                                class="block text-label text-ink-700 uppercase"
                                >Nomor ponsel</label
                            >
                            <input
                                id="phone"
                                v-model="form.phone"
                                type="tel"
                                class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label
                            for="email"
                            class="block text-label text-ink-700 uppercase"
                            >Email</label
                        >
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.email"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="subject"
                            class="block text-label text-ink-700 uppercase"
                        >
                            Subjek <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="subject"
                            v-model="form.subject"
                            type="text"
                            required
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.subject"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.subject }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="message"
                            class="block text-label text-ink-700 uppercase"
                        >
                            Pesan <span class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="message"
                            v-model="form.message"
                            rows="4"
                            required
                            class="mt-1.5 w-full rounded-md border border-line-300 bg-white px-3 py-2 text-body text-ink-900 focus:border-brand-500 focus:outline-none"
                        />
                        <p
                            v-if="form.errors.message"
                            class="mt-1 text-body-sm text-destructive"
                        >
                            {{ form.errors.message }}
                        </p>
                    </div>

                    <!-- Honeypot: hidden from real users -->
                    <input
                        v-model="form.website"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                        class="hidden"
                        aria-hidden="true"
                    />

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center rounded-md bg-brand-600 px-6 font-semibold text-paper transition-colors duration-150 hover:bg-brand-700 disabled:opacity-60"
                    >
                        Kirim pesan
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
