<script setup lang="ts">
/**
 * editor for the portal's landing page (srs f-01.1).
 *
 * everything a visitor reads above the data sections: the hero heading,
 * standfirst, backdrop image, the two calls to action, the three highlight
 * facts, and the short introduction that heads each section below.
 *
 * every field may be left empty — the portal falls back to the wording shipped
 * with the app — so the form says so rather than marking things required.
 * submits as multipart because the hero image rides along.
 */
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

type Highlight = { label: string; value: string };
type SectionCopy = { eyebrow: string; title: string; description: string };

const props = defineProps<{
    hero: {
        eyebrow: string;
        headline: string;
        description: string;
        image: string | null;
        primary_label: string;
        primary_href: string;
        secondary_label: string;
        secondary_href: string;
        highlights: Highlight[];
    };
    sections: Record<string, SectionCopy>;
}>();

const existingImage = ref<string | null>(props.hero.image);
const imagePreview = ref<string | null>(null);

const SECTION_LABELS: Record<string, string> = {
    statistics: 'Bagian “Kampung dalam angka”',
    services: 'Bagian “Layanan e-surat”',
    potential: 'Bagian “Potensi kampung”',
    news: 'Bagian “Kabar kampung”',
};

const form = useForm({
    hero: {
        eyebrow: props.hero.eyebrow,
        headline: props.hero.headline,
        description: props.hero.description,
        primary_label: props.hero.primary_label,
        primary_href: props.hero.primary_href,
        secondary_label: props.hero.secondary_label,
        secondary_href: props.hero.secondary_href,
        highlights: props.hero.highlights.map((h) => ({ ...h })),
    },
    sections: Object.fromEntries(
        Object.entries(props.sections).map(([key, copy]) => [key, { ...copy }]),
    ) as Record<string, SectionCopy>,
    image: null as File | null,
    remove_image: false,
});

function onImage(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    form.remove_image = false;
    imagePreview.value = file ? URL.createObjectURL(file) : null;
}

function clearImage(): void {
    form.image = null;
    imagePreview.value = null;
    existingImage.value = null;
    form.remove_image = true;
}

function submit(): void {
    form.post('/publikasi/home', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Halaman Depan" />

    <div class="mx-auto max-w-3xl space-y-6">
        <DashboardHeader
            title="Halaman depan portal"
            description="Teks dan gambar yang tampil paling pertama saat warga membuka portal kampung."
        />

        <p
            class="rounded-card border border-line-200 bg-surface-50 p-4 text-body-sm text-ink-700"
        >
            Kolom yang dikosongkan akan kembali memakai teks bawaan, jadi
            halaman depan tidak akan pernah tampil kosong.
        </p>

        <form class="space-y-6" @submit.prevent="submit">
            <!-- Hero -->
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Bagian utama (hero)</h2>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="eyebrow"
                    >
                        Baris kecil di atas judul
                        <span class="text-ink-400">(opsional)</span>
                    </label>
                    <input
                        id="eyebrow"
                        v-model="form.hero.eyebrow"
                        type="text"
                        placeholder="Kosongkan untuk menampilkan kecamatan & kabupaten"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                    />
                    <InputError :message="form.errors['hero.eyebrow']" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="headline"
                        >Judul utama</label
                    >
                    <input
                        id="headline"
                        v-model="form.hero.headline"
                        type="text"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                    />
                    <InputError :message="form.errors['hero.headline']" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="description"
                        >Paragraf pengantar</label
                    >
                    <textarea
                        id="description"
                        v-model="form.hero.description"
                        rows="4"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body leading-relaxed"
                    />
                    <InputError :message="form.errors['hero.description']" />
                </div>

                <!-- Hero image -->
                <div>
                    <label class="block text-body-sm font-medium text-ink-800">
                        Gambar hero
                        <span class="text-ink-400"
                            >(opsional, JPG/PNG/WebP maks. 4 MB)</span
                        >
                    </label>
                    <div
                        class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-center"
                    >
                        <div
                            class="h-24 w-36 shrink-0 overflow-hidden rounded-lg border border-line-200 bg-surface-50"
                        >
                            <img
                                v-if="imagePreview ?? existingImage"
                                :src="imagePreview ?? existingImage ?? ''"
                                alt="Pratinjau gambar hero"
                                class="size-full object-cover"
                            />
                            <div
                                v-else
                                class="flex size-full items-center justify-center px-2 text-center text-xs text-ink-400"
                            >
                                Memakai lambang Kabupaten Berau
                            </div>
                        </div>
                        <div class="min-w-0 space-y-2">
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full max-w-full text-body-sm text-ink-700 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700"
                                @change="onImage"
                            />
                            <button
                                v-if="imagePreview ?? existingImage"
                                type="button"
                                class="text-body-sm font-medium text-destructive hover:underline"
                                @click="clearImage"
                            >
                                Hapus gambar
                            </button>
                        </div>
                    </div>
                    <InputError :message="form.errors.image" />
                </div>

                <!-- Calls to action -->
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="p-label"
                            >Tombol utama</label
                        >
                        <input
                            id="p-label"
                            v-model="form.hero.primary_label"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                        <input
                            v-model="form.hero.primary_href"
                            type="text"
                            placeholder="/profile"
                            class="mt-2 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm tabular"
                        />
                        <InputError
                            :message="form.errors['hero.primary_href']"
                        />
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="s-label"
                            >Tombol kedua</label
                        >
                        <input
                            id="s-label"
                            v-model="form.hero.secondary_label"
                            type="text"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                        <input
                            v-model="form.hero.secondary_href"
                            type="text"
                            placeholder="/services"
                            class="mt-2 h-11 w-full rounded-md border border-line-300 px-3 text-body-sm tabular"
                        />
                        <InputError
                            :message="form.errors['hero.secondary_href']"
                        />
                    </div>
                </div>

                <!-- Highlights -->
                <div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                        >
                            Sorotan singkat
                            <span class="text-ink-400">(maks. 4)</span>
                        </label>
                        <button
                            v-if="form.hero.highlights.length < 4"
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-8"
                            @click="
                                form.hero.highlights.push({
                                    label: '',
                                    value: '',
                                })
                            "
                        >
                            <Plus
                                :size="15"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                            Tambah sorotan
                        </button>
                    </div>

                    <div class="mt-2 space-y-2">
                        <div
                            v-for="(row, index) in form.hero.highlights"
                            :key="index"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <input
                                v-model="row.label"
                                type="text"
                                placeholder="Judul, mis. Wilayah"
                                class="h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10 sm:w-1/3"
                            />
                            <input
                                v-model="row.value"
                                type="text"
                                placeholder="Keterangan singkat"
                                class="h-11 flex-1 rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                            />
                            <button
                                type="button"
                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                                @click="form.hero.highlights.splice(index, 1)"
                            >
                                <X
                                    :size="16"
                                    :stroke-width="1.5"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">Hapus sorotan</span>
                            </button>
                        </div>
                        <p
                            v-if="!form.hero.highlights.length"
                            class="text-body-sm text-ink-500"
                        >
                            Belum ada sorotan. Tanpa isian, portal menampilkan
                            tiga sorotan bawaan.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Section intros -->
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <div>
                    <h2 class="text-h4 text-ink-900">Judul tiap bagian</h2>
                    <p class="mt-1 text-body-sm text-ink-500">
                        Pengantar singkat yang berada di atas setiap kelompok
                        konten pada halaman depan.
                    </p>
                </div>

                <fieldset
                    v-for="(copy, key) in form.sections"
                    :key="key"
                    class="space-y-3 border-t border-line-200 pt-4 first:border-0 first:pt-0"
                >
                    <legend class="text-body-sm font-semibold text-ink-800">
                        {{ SECTION_LABELS[key] ?? key }}
                    </legend>
                    <input
                        v-model="copy.eyebrow"
                        type="text"
                        placeholder="Label kecil"
                        class="h-11 w-full rounded-md border border-line-300 px-3 text-body-sm"
                    />
                    <input
                        v-model="copy.title"
                        type="text"
                        placeholder="Judul bagian"
                        class="h-11 w-full rounded-md border border-line-300 px-3 text-body"
                    />
                    <textarea
                        v-model="copy.description"
                        rows="2"
                        placeholder="Kalimat penjelas"
                        class="w-full rounded-md border border-line-300 px-3 py-2 text-body-sm"
                    />
                </fieldset>
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-12 w-full items-center justify-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60 sm:w-auto"
                >
                    Simpan halaman depan
                </button>
            </div>
        </form>
    </div>
</template>
