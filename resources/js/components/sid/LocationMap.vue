<script setup lang="ts">
/**
 * location panel with coordinates and a link out to a map service.
 *
 * a third-party map is loaded on demand rather than embedded by default: an
 * embedded tile server would send every visitor's ip to an external party
 * before they asked for a map (srs nf-11, design system §1).
 */
import { ExternalLink, MapPin } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        lat: number;
        lng: number;
        label: string;
        zoom?: number;
    }>(),
    { zoom: 13 },
);

const mapLoaded = ref(false);

const osmUrl = computed(
    () =>
        `https://www.openstreetmap.org/?mlat=${props.lat}&mlon=${props.lng}#map=${props.zoom}/${props.lat}/${props.lng}`,
);

const embedUrl = computed(() => {
    const d = 0.02;

    return `https://www.openstreetmap.org/export/embed.html?bbox=${props.lng - d}%2C${props.lat - d}%2C${props.lng + d}%2C${props.lat + d}&layer=mapnik&marker=${props.lat}%2C${props.lng}`;
});
</script>

<template>
    <div class="overflow-hidden rounded-card border border-line-200 bg-white">
        <div class="relative aspect-[16/9] bg-brand-900">
            <iframe
                v-if="mapLoaded"
                :src="embedUrl"
                class="size-full"
                :title="`Peta lokasi ${label}`"
                loading="lazy"
                referrerpolicy="no-referrer"
            />

            <template v-else>
                <div
                    class="size-full bg-gradient-to-br from-brand-900 via-brand-800 to-brand-500"
                    aria-hidden="true"
                />
                <div
                    class="absolute inset-0 bg-motif opacity-[0.12]"
                    aria-hidden="true"
                />

                <div
                    class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center"
                >
                    <MapPin
                        :size="26"
                        :stroke-width="1.5"
                        class="text-paper"
                        aria-hidden="true"
                    />
                    <p class="text-body-sm text-brand-100">
                        Peta dimuat dari OpenStreetMap. Klik untuk menampilkan.
                    </p>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center rounded-md bg-white px-5 text-body-sm font-semibold text-brand-700 hover:bg-brand-50"
                        @click="mapLoaded = true"
                    >
                        Tampilkan peta
                    </button>
                </div>
            </template>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-3 border-t border-line-200 px-5 py-4"
        >
            <div>
                <p class="text-label text-ink-500 uppercase">Titik koordinat</p>
                <p class="mt-1 text-body-sm text-ink-900 tabular">
                    {{ lat.toFixed(4) }}° LU, {{ lng.toFixed(4) }}° BT
                </p>
            </div>

            <a
                :href="osmUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 underline-offset-4 hover:underline"
            >
                Buka di peta
                <ExternalLink
                    :size="15"
                    :stroke-width="1.5"
                    aria-hidden="true"
                />
            </a>
        </div>
    </div>
</template>
