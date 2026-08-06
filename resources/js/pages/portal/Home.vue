<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, QrCode } from '@lucide/vue';
import { computed } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import SectionHeading from '@/components/sid/SectionHeading.vue';
import ServiceCard from '@/components/sid/ServiceCard.vue';
import StatCard from '@/components/sid/StatCard.vue';
import type {
    ContentSummary,
    Service,
    Statistic,
    VillageIdentity,
} from '@/types/sid';

defineProps<{
    profile: { head_greeting?: string; vision?: string };
    statistics: Statistic[];
    services: Service[];
    news: ContentSummary[];
    tourism: ContentSummary[];
    products: ContentSummary[];
}>();

const village = computed(() => usePage().props.village as VillageIdentity);
</script>

<template>
    <Head title="Beranda">
        <meta
            name="description"
            content="Portal resmi Kampung Biatan Ilir, Kecamatan Biatan, Kabupaten Berau. Ajukan surat secara daring, kenali potensi kampung, dan pantau proses layanan Anda."
        />
    </Head>

    <!-- hero. it introduces the village first; the letter service is offered as
         a secondary action, because a visitor may well be here to get to know
         biatan ilir rather than to file a request. -->
    <section class="relative isolate screen-section overflow-hidden">
        <div
            class="absolute inset-0 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-500"
            aria-hidden="true"
        />
        <div
            class="absolute inset-0 bg-motif opacity-[0.10]"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto w-full max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
        >
            <div
                class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-16"
            >
                <div>
                    <p class="text-label text-brand-100 uppercase">
                        Kecamatan {{ village?.district }} · Kabupaten
                        {{ village?.regency }} · {{ village?.province }}
                    </p>

                    <h1
                        class="mt-4 max-w-3xl font-heading text-[2.125rem] leading-[1.15] font-extrabold tracking-[-0.02em] text-paper md:text-display"
                    >
                        Selamat datang di Kampung
                        {{ village?.village_name ?? 'Biatan Ilir' }}
                    </h1>

                    <p class="mt-5 measure text-body-lg text-brand-100">
                        Kampung pesisir di hilir Sungai Biatan yang berbatasan
                        langsung dengan Selat Makassar. Warganya hidup dari
                        perkebunan, pertanian, dan hasil laut, dengan tradisi
                        gotong royong yang masih terpelihara.
                    </p>

                    <!-- full-width, stacked calls to action on a phone: side by
                         side they wrap into two ragged rows and each ends up
                         narrower than a comfortable thumb target. -->
                    <div
                        class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap"
                    >
                        <Link
                            href="/profile"
                            class="inline-flex h-13 items-center justify-center gap-2 rounded-md bg-cta-600 px-7 text-body font-semibold text-cta-ink transition-colors duration-150 hover:bg-cta-700 hover:text-paper sm:justify-start"
                        >
                            Kenali kampung kami
                            <ArrowRight
                                :size="18"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </Link>

                        <Link
                            href="/services"
                            class="inline-flex h-13 items-center justify-center rounded-md border border-white/40 px-7 text-body font-semibold text-paper transition-colors duration-150 hover:bg-white/10 sm:justify-start"
                        >
                            Layanan surat warga
                        </Link>
                    </div>

                    <!-- a short orientation so a first-time visitor knows what
                         this portal holds before scrolling. -->
                    <dl
                        class="mt-10 grid max-w-2xl gap-5 border-t border-white/20 pt-6 sm:mt-12 sm:grid-cols-3 sm:gap-6 sm:pt-8"
                    >
                        <div>
                            <dt class="text-label text-brand-100 uppercase">
                                Wilayah
                            </dt>
                            <dd class="mt-1 text-body text-paper">
                                Tiga dusun di sepanjang jalan poros dan tepi
                                sungai
                            </dd>
                        </div>
                        <div>
                            <dt class="text-label text-brand-100 uppercase">
                                Potensi
                            </dt>
                            <dd class="mt-1 text-body text-paper">
                                Kopi, kelapa, hasil laut, dan kerajinan rotan
                            </dd>
                        </div>
                        <div>
                            <dt class="text-label text-brand-100 uppercase">
                                Pelayanan
                            </dt>
                            <dd class="mt-1 text-body text-paper">
                                Pengajuan surat daring, gratis untuk warga
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- the kabupaten berau emblem anchors the introduction. hidden
                     on small screens, where the text should have the full width. -->
                <div class="hidden lg:block">
                    <img
                        src="/logo_berau.svg"
                        alt="Lambang Kabupaten Berau"
                        class="size-56 object-contain drop-shadow-lg xl:size-64"
                        decoding="async"
                    />
                </div>
            </div>
        </div>
    </section>

    <!-- Statistik -->
    <section
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <SectionHeading
            eyebrow="Kampung dalam angka"
            title="Gambaran singkat Kampung Biatan Ilir"
            description="Setiap angka disertai sumber dan tanggal pembaruan agar dapat dipertanggungjawabkan."
            link="/profile"
            link-label="Profil lengkap"
        />

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                v-for="stat in statistics"
                :key="stat.label"
                :stat="stat"
            />
        </div>
    </section>

    <!-- Layanan -->
    <section class="screen-section border-y border-line-200 bg-surface-50">
        <div class="mx-auto max-w-[1200px] px-4 py-12 sm:px-6 md:py-16">
            <SectionHeading
                eyebrow="Layanan surat"
                title="Layanan yang paling sering diminta warga"
                description="Semua layanan gratis. Anda hanya perlu akun terverifikasi dan berkas persyaratan dalam bentuk foto atau PDF."
                link="/services"
                link-label="Semua layanan"
            />

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ServiceCard
                    v-for="item in services"
                    :key="item.slug"
                    :href="`/services/${item.slug}`"
                    :name="item.name"
                    :description="item.description"
                    :icon="item.icon"
                    :estimated-days="item.estimated_days"
                    :fee="item.fee"
                />
            </div>

            <!-- Verifikasi QR -->
            <div
                class="mt-10 flex flex-col items-start gap-5 rounded-card border border-line-200 bg-white p-6 sm:flex-row sm:items-center"
            >
                <span
                    class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                >
                    <QrCode :size="24" :stroke-width="1.5" aria-hidden="true" />
                </span>

                <div class="flex-1">
                    <h3 class="text-h4 text-ink-900">
                        Menerima surat dari Kampung Biatan Ilir?
                    </h3>
                    <p class="mt-1 text-body-sm text-ink-500">
                        Pindai kode QR pada surat, atau masukkan kodenya di
                        halaman verifikasi untuk memastikan surat tersebut asli
                        dan masih berlaku.
                    </p>
                </div>

                <Link
                    href="/verify"
                    class="inline-flex h-11 shrink-0 items-center rounded-md border border-line-300 px-5 text-body-sm font-semibold text-brand-700 transition-colors duration-150 hover:bg-brand-50"
                >
                    Verifikasi surat
                </Link>
            </div>
        </div>
    </section>

    <!-- Sambutan -->
    <section
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-16">
            <div>
                <p class="text-label text-brand-600 uppercase">
                    Sambutan Kepala Kampung
                </p>
                <blockquote class="mt-5 border-l-2 border-brand-500 pl-6">
                    <p
                        class="font-heading text-h3 leading-relaxed text-ink-900"
                    >
                        “{{ profile.head_greeting }}”
                    </p>
                </blockquote>

                <div
                    class="mt-8 rounded-card border border-line-200 bg-surface-50 p-6"
                >
                    <p class="text-label text-ink-500 uppercase">
                        Visi Kampung
                    </p>
                    <p class="mt-2 text-body-lg text-ink-700">
                        {{ profile.vision }}
                    </p>
                </div>
            </div>

            <aside class="rounded-card border border-line-200 bg-white p-6">
                <h2 class="text-h4 text-ink-900">Kantor Kampung Biatan Ilir</h2>

                <dl class="mt-4 space-y-4 text-body-sm">
                    <div>
                        <dt class="text-label text-ink-500 uppercase">
                            Alamat
                        </dt>
                        <dd class="mt-1 text-ink-700">
                            {{ village?.office_address }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-label text-ink-500 uppercase">
                            Jam pelayanan
                        </dt>
                        <dd class="mt-1 space-y-1 text-ink-700">
                            <p
                                v-for="slot in village?.service_hours ?? []"
                                :key="slot.day"
                            >
                                <span class="font-medium">{{ slot.day }}</span>
                                — {{ slot.hours }}
                            </p>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-label text-ink-500 uppercase">
                            Kontak
                        </dt>
                        <dd class="mt-1 text-ink-700">
                            {{ village?.phone }}<br />
                            {{ village?.email }}
                        </dd>
                    </div>
                </dl>

                <Link
                    href="/structure"
                    class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-md border border-line-300 px-4 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
                >
                    Lihat struktur & kirim pesan
                </Link>
            </aside>
        </div>
    </section>

    <!-- Wisata & produk -->
    <section class="screen-section border-t border-line-200 bg-surface-50">
        <div class="mx-auto max-w-[1200px] px-4 py-12 sm:px-6 md:py-16">
            <SectionHeading
                eyebrow="Potensi kampung"
                title="Destinasi wisata"
                description="Tempat yang dapat Anda kunjungi di Biatan Ilir, lengkap dengan rute, fasilitas, dan kontak pengelola."
                link="/tourism"
                link-label="Semua destinasi"
            />

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ContentCard
                    v-for="item in tourism"
                    :key="item.slug"
                    :content="item"
                    :href="`/tourism/${item.slug}`"
                />
            </div>

            <div class="mt-16">
                <SectionHeading
                    title="Produk & keunikan kampung"
                    description="Hasil bumi dan kerajinan warga yang dapat dipesan langsung ke pelaku usaha."
                    link="/products"
                    link-label="Semua produk"
                />

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <ContentCard
                        v-for="item in products"
                        :key="item.slug"
                        :content="item"
                        :href="`/products/${item.slug}`"
                    />
                </div>
            </div>
        </div>
    </section>

    <!-- Berita -->
    <section
        class="mx-auto screen-section max-w-[1200px] px-4 py-12 sm:px-6 md:py-16"
    >
        <SectionHeading
            eyebrow="Kabar kampung"
            title="Berita & pengumuman"
            link="/news"
            link-label="Arsip berita"
        />

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <ContentCard
                v-for="item in news"
                :key="item.slug"
                :content="item"
                :href="`/news/${item.slug}`"
            />
        </div>
    </section>
</template>
