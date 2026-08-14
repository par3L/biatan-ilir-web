<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ChevronDown, QrCode } from '@lucide/vue';
import { computed } from 'vue';
import ContentCard from '@/components/sid/ContentCard.vue';
import SectionHeading from '@/components/sid/SectionHeading.vue';
import ServiceCard from '@/components/sid/ServiceCard.vue';
import StatCard from '@/components/sid/StatCard.vue';
import { banner } from '@/lib/banners';
import type {
    ContentSummary,
    Service,
    Statistic,
    VillageIdentity,
} from '@/types/sid';

type Cta = { label: string; href: string };
type Hero = {
    eyebrow?: string;
    headline?: string;
    description?: string;
    image?: string | null;
    primary_label?: string;
    primary_href?: string;
    secondary_label?: string;
    secondary_href?: string;
    highlights?: { label: string; value: string }[];
};
type SectionCopy = { eyebrow?: string; title?: string; description?: string };

const props = defineProps<{
    hero?: Hero;
    sections?: Record<string, SectionCopy>;
    profile: { head_greeting?: string; vision?: string };
    statistics: Statistic[];
    services: Service[];
    news: ContentSummary[];
    tourism: ContentSummary[];
    products: ContentSummary[];
}>();

const village = computed(() => usePage().props.village as VillageIdentity);

/**
 * every piece of landing-page copy is editable from the dashboard, so each read
 * falls back to the wording shipped with the app. clearing a field in the editor
 * therefore restores the default rather than leaving a blank heading.
 */
function text(value: string | undefined | null, fallback: string): string {
    const trimmed = (value ?? '').trim();

    return trimmed === '' ? fallback : trimmed;
}

function section(key: string, fallback: SectionCopy): SectionCopy {
    const copy = props.sections?.[key] ?? {};

    return {
        eyebrow: text(copy.eyebrow, fallback.eyebrow ?? ''),
        title: text(copy.title, fallback.title ?? ''),
        description: text(copy.description, fallback.description ?? ''),
    };
}

const heroHighlights = computed(() =>
    props.hero?.highlights?.length
        ? props.hero.highlights
        : [
              {
                  label: 'Wilayah',
                  value: 'Lima RT di sepanjang jalan poros dan tepi sungai',
              },
              {
                  label: 'Potensi',
                  value: 'Kopi, kelapa, hasil laut, dan kerajinan rotan',
              },
              {
                  label: 'Pelayanan',
                  value: 'Pengajuan surat daring, gratis untuk warga',
              },
          ],
);

const primaryCta = computed<Cta>(() => ({
    label: text(props.hero?.primary_label, 'Kenali kampung kami'),
    href: text(props.hero?.primary_href, '/profile'),
}));

const secondaryCta = computed<Cta>(() => ({
    label: text(props.hero?.secondary_label, 'Layanan e-surat warga'),
    href: text(props.hero?.secondary_href, '/services'),
}));

const statisticsCopy = computed(() =>
    section('statistics', {
        eyebrow: 'Kampung dalam angka',
        title: 'Gambaran singkat Kampung Biatan Ilir',
        description:
            'Setiap angka disertai sumber dan tanggal pembaruan agar dapat dipertanggungjawabkan.',
    }),
);

const servicesCopy = computed(() =>
    section('services', {
        eyebrow: 'Layanan e-surat',
        title: 'Layanan yang paling sering diminta warga',
        description:
            'Semua layanan gratis. Anda hanya perlu akun terverifikasi dan berkas persyaratan dalam bentuk foto atau PDF.',
    }),
);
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
    <section
        class="relative isolate screen-section overflow-hidden bg-brand-900"
    >
        <!-- a photograph of the coast behind the gradient. the gradient keeps
             its alpha so the place shows through on the right while the copy on
             the left keeps full contrast; brand-900 underneath means the hero
             is never unreadable, image or no image. loaded with a high fetch
             priority because it is the lcp element of the whole site. -->
        <!-- `hero-photo` is a 40-second ken-burns drift. it animates transform
             only, on an image that is already painted at full opacity, so it
             costs nothing in largest-contentful-paint — unlike animating the
             headline, which is the documented way to wreck it. the reduced
             motion block in app.css stops it dead. -->
        <img
            :src="banner.default"
            alt=""
            aria-hidden="true"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 -z-10 size-full hero-photo object-cover"
        />

        <!-- one scrim, left to right, instead of the three stacked layers this
             replaced.

             the old treatment ran a diagonal wash at 95/85/60 percent over a
             radial vignette over the motif, and between them the coast was
             barely readable as a photograph at all. this is a single pass that
             is heavy where the words are and light where they are not: opaque
             enough on the left to hold white type against a bright patch of
             water, thin enough on the right that the place shows.

             the direction changes at md, and that is the part that matters.
             a left-to-right scrim works on a wide screen because the copy sits
             in the left column and the right half is empty — but on a phone the
             text spans the whole width, so the same gradient leaves the last
             lines sitting over its thinnest end. measured against the real
             photograph at 390px it put the eyebrow at 2.36:1, well under the
             4.5:1 floor. below md the scrim therefore runs top to bottom
             instead: heavy across the full width where the words are, easing
             off toward the empty lower part of the band. -->
        <div
            class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-900/92 via-brand-900/86 to-brand-900/60 md:bg-gradient-to-r md:from-brand-900/92 md:via-brand-900/68 md:to-brand-900/30"
            aria-hidden="true"
        />

        <!-- the motif stays, at half its old strength: enough to read as a
             deliberate surface, not enough to sit on top of the photograph. -->
        <div
            class="absolute inset-0 -z-10 bg-motif opacity-[0.05]"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto w-full max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
        >
            <div
                class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-16"
            >
                <div>
                    <!-- identity lockup: the kabupaten emblem beside the words
                         it belongs to, separated by a hairline rule.

                         this is the shape official mastheads use, and it is why
                         the emblem works here where a 224px version floating
                         beside the headline did not. at 44px its heraldic
                         detail still reads, it sits on the same baseline grid
                         as the type, and it supports the words rather than
                         competing with the one line the hero exists to say.

                         the size is fixed rather than fluid: an emblem that
                         grew with the viewport would drift out of alignment
                         with the text it is locked to. -->
                    <div class="flex items-center gap-3">
                        <img
                            src="/logo_berau.webp"
                            alt="Lambang Kabupaten Berau"
                            width="430"
                            height="512"
                            class="h-11 w-auto shrink-0 drop-shadow-sm"
                            decoding="async"
                        />

                        <span
                            class="h-9 w-px shrink-0 bg-paper/25"
                            aria-hidden="true"
                        />

                        <p
                            class="min-w-0 text-label break-words text-brand-100 uppercase"
                        >
                            <template v-if="hero?.eyebrow">{{
                                hero.eyebrow
                            }}</template>
                            <template v-else>
                                Pemerintah Kabupaten {{ village?.regency
                                }}<br />
                                Kecamatan {{ village?.district }} ·
                                {{ village?.province }}
                            </template>
                        </p>
                    </div>

                    <h1
                        class="mt-4 max-w-3xl font-heading text-[2.125rem] leading-[1.15] font-extrabold tracking-[-0.02em] text-paper md:text-display"
                    >
                        {{
                            text(
                                hero?.headline,
                                `Selamat datang di Kampung ${village?.village_name ?? 'Biatan Ilir'}`,
                            )
                        }}
                    </h1>

                    <!-- 18px lead type is right on a wide screen and costly on
                         a narrow one: at 390px it ran to six lines before the
                         first button. body size below `sm`, the token above. -->
                    <p
                        class="mt-4 measure text-body whitespace-pre-line text-brand-100 sm:mt-5 sm:text-body-lg"
                    >
                        {{
                            text(
                                hero?.description,
                                'Kampung pesisir di hilir Sungai Biatan yang berbatasan langsung dengan Selat Makassar. Warganya hidup dari perkebunan, pertanian, dan hasil laut, dengan tradisi gotong royong yang masih terpelihara.',
                            )
                        }}
                    </p>

                    <!-- full-width, stacked calls to action on a phone: side by
                         side they wrap into two ragged rows and each ends up
                         narrower than a comfortable thumb target. -->
                    <div
                        class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap"
                    >
                        <Link
                            :href="primaryCta.href"
                            class="inline-flex h-13 items-center justify-center gap-2 rounded-md bg-cta-600 px-7 text-body font-semibold text-cta-ink transition-colors duration-150 hover:bg-cta-700 hover:text-paper sm:justify-start"
                        >
                            {{ primaryCta.label }}
                            <ArrowRight
                                :size="18"
                                :stroke-width="1.5"
                                aria-hidden="true"
                            />
                        </Link>

                        <Link
                            :href="secondaryCta.href"
                            class="inline-flex h-13 items-center justify-center rounded-md border border-white/40 px-7 text-body font-semibold text-paper transition-colors duration-150 hover:bg-white/10 sm:justify-start"
                        >
                            {{ secondaryCta.label }}
                        </Link>
                    </div>

                    <!-- a short orientation so a first-time visitor knows what
                         this portal holds before scrolling. editable from the
                         dashboard; falls back to the shipped three. -->
                    <dl
                        v-if="heroHighlights.length"
                        class="mt-7 grid max-w-2xl gap-3.5 border-t border-white/20 pt-5 sm:mt-12 sm:grid-cols-3 sm:gap-6 sm:pt-8"
                    >
                        <div
                            v-for="item in heroHighlights"
                            :key="item.label"
                            class="min-w-0"
                        >
                            <dt class="text-label text-brand-100 uppercase">
                                {{ item.label }}
                            </dt>
                            <dd class="mt-1 text-body text-paper">
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- the office's own photograph, when it has uploaded one.
                     nothing otherwise.

                     the fallback used to be the kabupaten emblem at 224px with
                     a drop shadow, floated beside the headline. two things were
                     wrong with that. a coat of arms is an identity mark, not
                     hero art — enlarged to that size its fine heraldic detail
                     turns to noise and it competes with the one line the hero
                     exists to deliver. and the same emblem already sits in the
                     header, three centimetres above it, so the hero was
                     repeating the site's identity instead of stating the
                     village's welcome.

                     with no second column the grid's `auto` track collapses and
                     the copy takes the full width, which is what the photograph
                     behind it wants: one subject, not two. -->
                <div v-if="hero?.image" class="hidden lg:block">
                    <img
                        :src="hero.image"
                        alt=""
                        class="h-64 w-96 rounded-card object-cover shadow-md ring-1 ring-white/15 xl:h-72 xl:w-[28rem]"
                        decoding="async"
                    />
                </div>
            </div>
        </div>

        <!-- the same scroll cue the inner pages carry, so a full-height band
             always says there is more below it. md and up only: on a phone the
             next section already peeks over the fold. -->
        <div
            class="pointer-events-none absolute inset-x-0 bottom-6 hidden justify-center md:flex"
            aria-hidden="true"
        >
            <ChevronDown
                :size="26"
                :stroke-width="1.5"
                class="text-brand-900/40 motion-safe:animate-bounce"
            />
        </div>
    </section>

    <!-- Statistik -->
    <section
        class="mx-auto screen-section max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
    >
        <SectionHeading
            :eyebrow="statisticsCopy.eyebrow"
            :title="statisticsCopy.title ?? ''"
            :description="statisticsCopy.description"
            link="/profile"
            link-label="Profil lengkap"
        />

        <!-- two per row on a phone. one column meant four ~250px cards in a
             stack, so the figures that are meant to be a glance at the village
             took most of a screen each. `sm:` and up are untouched. -->
        <div
            v-reveal.stagger
            class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-4 lg:grid-cols-4"
        >
            <StatCard
                v-for="stat in statistics"
                :key="stat.label"
                :stat="stat"
            />
        </div>
    </section>

    <!-- Layanan -->
    <section class="screen-section border-y border-line-200 bg-surface-50">
        <div
            class="mx-auto max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
        >
            <SectionHeading
                :eyebrow="servicesCopy.eyebrow"
                :title="servicesCopy.title ?? ''"
                :description="servicesCopy.description"
                link="/services"
                link-label="Semua layanan"
            />

            <div
                v-reveal.stagger
                class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 lg:grid-cols-3"
            >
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
        class="mx-auto screen-section max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
    >
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-16">
            <div>
                <p class="text-label text-brand-600 uppercase">
                    Sambutan Kepala Kampung
                </p>
                <!-- narrower rule, tighter leading and body-size vision copy
                     below `sm`. a pull quote set at 22px with relaxed leading
                     reads as generous on a desktop column and as a wall on a
                     390px one. every `sm:` value is the original. -->
                <blockquote
                    class="mt-4 border-l-2 border-brand-500 pl-4 sm:mt-5 sm:pl-6"
                >
                    <p
                        class="font-heading text-h3 leading-snug text-ink-900 sm:leading-relaxed"
                    >
                        “{{ profile.head_greeting }}”
                    </p>
                </blockquote>

                <div
                    class="mt-6 rounded-card border border-line-200 bg-surface-50 p-5 sm:mt-8 sm:p-6"
                >
                    <p class="text-label text-ink-500 uppercase">
                        Visi Kampung
                    </p>
                    <p class="mt-2 text-body text-ink-700 sm:text-body-lg">
                        {{ profile.vision }}
                    </p>
                </div>
            </div>

            <aside
                class="rounded-card border border-line-200 bg-white p-5 sm:p-6"
            >
                <h2 class="text-h4 text-ink-900">Kantor Kampung Biatan Ilir</h2>

                <dl class="mt-4 space-y-3.5 text-body-sm sm:space-y-4">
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
        <div
            class="mx-auto max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
        >
            <SectionHeading
                eyebrow="Potensi kampung"
                title="Destinasi wisata"
                description="Tempat yang dapat Anda kunjungi di Biatan Ilir, lengkap dengan rute, fasilitas, dan kontak pengelola."
                link="/tourism"
                link-label="Semua destinasi"
            />

            <div
                v-reveal.stagger
                class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 lg:grid-cols-3"
            >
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

                <div
                    v-reveal.stagger
                    class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 lg:grid-cols-4"
                >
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
        class="mx-auto screen-section max-w-[1200px] px-4 py-10 sm:px-6 sm:py-12 md:py-16"
    >
        <SectionHeading
            eyebrow="Kabar kampung"
            title="Berita & pengumuman"
            link="/news"
            link-label="Arsip berita"
        />

        <div
            v-reveal.stagger
            class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 lg:grid-cols-3"
        >
            <ContentCard
                v-for="item in news"
                :key="item.slug"
                :content="item"
                :href="`/news/${item.slug}`"
            />
        </div>
    </section>
</template>
