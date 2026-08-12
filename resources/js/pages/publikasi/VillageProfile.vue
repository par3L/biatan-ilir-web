<script setup lang="ts">
/**
 * editor for the village's front-page copy and office contact (srs f-01.1).
 *
 * covers the narrative texts a citizen reads on the portal — greeting, history,
 * vision & mission, demographics — plus the office contact block. saved by
 * merging into existing settings, so map/social keys are never disturbed.
 */
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

const props = defineProps<{
    profile: {
        head_greeting: string;
        history: string;
        vision: string;
        mission: string[];
        demographics: string;
    };
    identity: {
        office_address: string;
        phone: string;
        email: string;
        service_hours: { day: string; hours: string }[];
    };
}>();

const form = useForm({
    profile: {
        head_greeting: props.profile.head_greeting,
        history: props.profile.history,
        vision: props.profile.vision,
        mission: [...props.profile.mission],
        demographics: props.profile.demographics,
    },
    identity: {
        office_address: props.identity.office_address,
        phone: props.identity.phone,
        email: props.identity.email,
        service_hours: props.identity.service_hours.map((h) => ({ ...h })),
    },
});

function submit(): void {
    form.patch('/publikasi/profile', { preserveScroll: true });
}
</script>

<template>
    <Head title="Profil & Teks Depan" />

    <div class="mx-auto max-w-3xl space-y-6">
        <DashboardHeader
            title="Profil & teks depan kampung"
            description="Teks yang tampil pada halaman profil dan beranda portal publik."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <!-- Narrative -->
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Profil kampung</h2>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="greeting"
                    >
                        Sambutan pada beranda
                    </label>
                    <textarea
                        id="greeting"
                        v-model="form.profile.head_greeting"
                        rows="3"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body"
                    />
                    <InputError
                        :message="form.errors['profile.head_greeting']"
                    />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="vision"
                        >Visi</label
                    >
                    <textarea
                        id="vision"
                        v-model="form.profile.vision"
                        rows="2"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body"
                    />
                    <InputError :message="form.errors['profile.vision']" />
                </div>

                <div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            >Misi</label
                        >
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-8"
                            @click="form.profile.mission.push('')"
                        >
                            <Plus
                                :size="15"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            Tambah misi
                        </button>
                    </div>
                    <div class="mt-2 space-y-2">
                        <div
                            v-for="(_, index) in form.profile.mission"
                            :key="index"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <span
                                class="w-5 shrink-0 text-right text-body-sm text-ink-400 tabular"
                            >
                                {{ index + 1 }}.
                            </span>
                            <input
                                v-model="form.profile.mission[index]"
                                type="text"
                                class="h-11 flex-1 rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                            />
                            <button
                                type="button"
                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                                @click="form.profile.mission.splice(index, 1)"
                            >
                                <X
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus misi</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="history"
                        >Sejarah</label
                    >
                    <textarea
                        id="history"
                        v-model="form.profile.history"
                        rows="6"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body leading-relaxed"
                    />
                    <InputError :message="form.errors['profile.history']" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="demographics"
                    >
                        Kependudukan &amp; sosial
                    </label>
                    <textarea
                        id="demographics"
                        v-model="form.profile.demographics"
                        rows="6"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body leading-relaxed"
                    />
                    <InputError
                        :message="form.errors['profile.demographics']"
                    />
                </div>
            </div>

            <!-- Contact -->
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Kontak kantor kampung</h2>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="office_address"
                        >Alamat kantor</label
                    >
                    <textarea
                        id="office_address"
                        v-model="form.identity.office_address"
                        rows="2"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body"
                    />
                    <InputError
                        :message="form.errors['identity.office_address']"
                    />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="phone"
                            >Telepon</label
                        >
                        <input
                            id="phone"
                            v-model="form.identity.phone"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                        <InputError :message="form.errors['identity.phone']" />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="email"
                            >Email</label
                        >
                        <input
                            id="email"
                            v-model="form.identity.email"
                            type="email"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                        <InputError :message="form.errors['identity.email']" />
                    </div>
                </div>

                <div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            >Jam pelayanan</label
                        >
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-8"
                            @click="
                                form.identity.service_hours.push({
                                    day: '',
                                    hours: '',
                                })
                            "
                        >
                            <Plus
                                :size="15"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            Tambah baris
                        </button>
                    </div>
                    <div class="mt-2 space-y-2">
                        <div
                            v-for="(row, index) in form.identity.service_hours"
                            :key="index"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <!-- day on its own row below sm: two fields plus the
                                 delete button needed ~400px in a 280px card. -->
                            <input
                                v-model="row.day"
                                type="text"
                                placeholder="Hari, mis. Senin – Kamis"
                                class="h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10 sm:w-auto sm:flex-1"
                            />
                            <input
                                v-model="row.hours"
                                type="text"
                                placeholder="Jam, mis. 08.00 – 15.00 WITA"
                                class="h-11 flex-1 rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                            />
                            <button
                                type="button"
                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                                @click="
                                    form.identity.service_hours.splice(index, 1)
                                "
                            >
                                <X
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus baris</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                >
                    Simpan perubahan
                </button>
            </div>
        </form>
    </div>
</template>
