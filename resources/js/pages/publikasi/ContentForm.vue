<script setup lang="ts">
/**
 * create / edit form for public content (srs f-01.7).
 *
 * one form serves every editorial type. a cover image is optional and uploaded
 * to the public disk; the free-form key/value facts feed the product and
 * tourism detail pages. submits as multipart so the image rides along.
 */
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

type MetaRow = { key: string; value: string };
type ContentEdit = {
    id: number;
    type: string;
    title: string;
    slug: string;
    summary: string;
    body: string;
    category: string | null;
    status: string;
    published_at: string | null;
    image: string | null;
    meta: MetaRow[];
};

const props = defineProps<{
    content: ContentEdit | null;
    types: { value: string; label: string }[];
}>();

const isEdit = props.content !== null;
const existingImage = ref<string | null>(props.content?.image ?? null);
const imagePreview = ref<string | null>(null);

const form = useForm({
    type: props.content?.type ?? 'news',
    title: props.content?.title ?? '',
    slug: props.content?.slug ?? '',
    category: props.content?.category ?? '',
    summary: props.content?.summary ?? '',
    body: props.content?.body ?? '',
    status: props.content?.status ?? 'draft',
    published_at: props.content?.published_at ?? '',
    image: null as File | null,
    remove_image: false,
    meta: (props.content?.meta ?? []) as MetaRow[],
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

function addMeta(): void {
    form.meta.push({ key: '', value: '' });
}

function removeMeta(index: number): void {
    form.meta.splice(index, 1);
}

function submit(): void {
    const url = isEdit
        ? `/publikasi/content/${props.content!.id}`
        : '/publikasi/content';

    // always post (laravel route). inertia sends multipart when a file is set.
    form.post(url, { forceFormData: true });
}
</script>

<template>
    <Head :title="isEdit ? 'Sunting Konten' : 'Tulis Konten'" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Link
            href="/publikasi/content"
            class="inline-flex items-center gap-1.5 text-body-sm font-medium text-ink-500 hover:text-brand-700"
        >
            <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
            Kembali ke daftar konten
        </Link>

        <DashboardHeader
            :title="isEdit ? 'Sunting konten' : 'Tulis konten baru'"
            description="Konten berstatus draf tidak tampil di portal sampai dipublikasikan."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div
                class="space-y-5 rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="type"
                            >Jenis konten</label
                        >
                        <select
                            id="type"
                            v-model="form.type"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body"
                        >
                            <option
                                v-for="t in types"
                                :key="t.value"
                                :value="t.value"
                            >
                                {{ t.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="category"
                        >
                            Kategori
                            <span class="text-ink-400">(opsional)</span>
                        </label>
                        <input
                            id="category"
                            v-model="form.category"
                            type="text"
                            placeholder="mis. Pengumuman, Perkebunan"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                        <InputError :message="form.errors.category" />
                    </div>
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="title"
                        >Judul</label
                    >
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="slug"
                    >
                        Slug URL
                        <span class="text-ink-400"
                            >(opsional, dibuat otomatis dari judul)</span
                        >
                    </label>
                    <input
                        id="slug"
                        v-model="form.slug"
                        type="text"
                        placeholder="otomatis-dari-judul"
                        class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body tabular"
                    />
                    <InputError :message="form.errors.slug" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="summary"
                    >
                        Ringkasan
                    </label>
                    <textarea
                        id="summary"
                        v-model="form.summary"
                        rows="2"
                        placeholder="Kalimat singkat untuk kartu dan pratinjau."
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body"
                    />
                    <InputError :message="form.errors.summary" />
                </div>

                <div>
                    <label
                        class="block text-body-sm font-medium text-ink-800"
                        for="body"
                        >Isi</label
                    >
                    <textarea
                        id="body"
                        v-model="form.body"
                        rows="12"
                        class="mt-1.5 w-full rounded-md border border-line-300 px-3 py-2 text-body leading-relaxed"
                    />
                    <p class="mt-1 text-xs text-ink-400">
                        Pisahkan paragraf dengan baris kosong.
                    </p>
                    <InputError :message="form.errors.body" />
                </div>
            </div>

            <!-- Cover image -->
            <div
                class="rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Gambar sampul</h2>
                <p class="mt-1 text-body-sm text-ink-500">
                    Opsional. JPG, PNG, atau WebP, maksimal 4 MB.
                </p>

                <!-- stacked on a phone: a file input renders its own "choose
                     file" button at the browser's width (~200px+), which next to
                     the 128px preview did not fit a phone card. -->
                <div
                    class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center"
                >
                    <div
                        class="h-24 w-32 shrink-0 overflow-hidden rounded-lg border border-line-200 bg-surface-50"
                    >
                        <img
                            v-if="imagePreview ?? existingImage"
                            :src="imagePreview ?? existingImage ?? ''"
                            alt="Pratinjau sampul"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-xs text-ink-400"
                        >
                            Tidak ada gambar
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

            <!-- Structured facts (products / tourism) -->
            <div
                class="rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-h4 text-ink-900">Info tambahan</h2>
                        <p class="mt-1 text-body-sm text-ink-500">
                            Pasangan label &amp; nilai, mis. Produsen, Harga,
                            Jam buka.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center gap-1.5 rounded-md border border-line-300 px-3 text-body-sm font-medium text-ink-700 hover:border-brand-500 sm:h-9"
                        @click="addMeta"
                    >
                        <Plus :size="16" :stroke-width="2" aria-hidden="true" />
                        Tambah baris
                    </button>
                </div>

                <div v-if="form.meta.length" class="mt-4 space-y-2">
                    <div
                        v-for="(row, index) in form.meta"
                        :key="index"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <!-- the label takes its own row on a phone; a third of a
                             phone card is too narrow to read what you typed. -->
                        <input
                            v-model="row.key"
                            type="text"
                            placeholder="Label"
                            class="h-11 w-full rounded-md border border-line-300 px-3 text-body-sm sm:h-10 sm:w-1/3"
                        />
                        <input
                            v-model="row.value"
                            type="text"
                            placeholder="Nilai"
                            class="h-11 flex-1 rounded-md border border-line-300 px-3 text-body-sm sm:h-10"
                        />
                        <button
                            type="button"
                            class="inline-flex size-11 shrink-0 items-center justify-center rounded-md border border-line-300 text-ink-500 hover:text-destructive sm:size-10"
                            @click="removeMeta(index)"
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
                <p v-else class="mt-3 text-body-sm text-ink-400">
                    Belum ada info tambahan.
                </p>
            </div>

            <!-- Publishing -->
            <div
                class="rounded-card border border-line-200 bg-white p-4 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Publikasi</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="status"
                            >Status</label
                        >
                        <select
                            id="status"
                            v-model="form.status"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 bg-white px-3 text-body"
                        >
                            <option value="draft">Draf (belum tampil)</option>
                            <option value="published">
                                Terbit (tampil di portal)
                            </option>
                        </select>
                    </div>
                    <div>
                        <label
                            class="block text-body-sm font-medium text-ink-800"
                            for="published_at"
                        >
                            Tanggal terbit
                            <span class="text-ink-400">(opsional)</span>
                        </label>
                        <input
                            id="published_at"
                            v-model="form.published_at"
                            type="datetime-local"
                            class="mt-1.5 h-11 w-full rounded-md border border-line-300 px-3 text-body"
                        />
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <Link
                    href="/publikasi/content"
                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-5 font-semibold text-ink-700 hover:bg-surface-50"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-6 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60"
                >
                    {{ isEdit ? 'Simpan perubahan' : 'Simpan konten' }}
                </button>
            </div>
        </form>
    </div>
</template>
