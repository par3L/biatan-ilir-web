<script setup lang="ts">
/**
 * an interactive google map, shown straight away.
 *
 * this uses google's keyless embed (`output=embed`), which needs no api key and
 * no billing: google serves the whole map inside the iframe, so nothing is added
 * to our own javascript bundle — it is the lightest way to show an interactive
 * google map. searching by place name ("Biatan Ilir, …") makes google draw the
 * administrative outline it already holds for the area, which is exactly the
 * boundary the office asked for, without us having to supply coordinates.
 *
 * it loads on view rather than on click. that is a deliberate change from the
 * earlier privacy-first gate: the office wants the map visible immediately. the
 * iframe is still lazy (it fetches as it scrolls into view, not before) and
 * carries `referrerpolicy="no-referrer"` so nothing about the visitor's page is
 * handed to google beyond the request itself.
 */
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        lat: number;
        lng: number;
        label: string;
        zoom?: number;
        /**
         * a place-name search, e.g. "Biatan Ilir, Berau". when set, google
         * resolves it and shows its own boundary highlight; when absent the map
         * falls back to the office coordinates with a marker.
         */
        query?: string;
    }>(),
    { zoom: 13 },
);

/** what google searches for: the place name if given, else the raw point. */
const searchTerm = computed(() =>
    props.query && props.query.trim() !== ''
        ? props.query.trim()
        : `${props.lat},${props.lng}`,
);

/** the keyless interactive embed. */
const embedUrl = computed(
    () =>
        `https://www.google.com/maps?q=${encodeURIComponent(searchTerm.value)}&z=${props.zoom}&hl=id&output=embed`,
);

/** the full google maps site, opened in a new tab for directions etc. */
const externalUrl = computed(
    () =>
        `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(searchTerm.value)}`,
);
</script>

<template>
    <div class="overflow-hidden rounded-card border border-line-200 bg-white">
        <div class="relative aspect-[16/9] bg-brand-900">
            <iframe
                :src="embedUrl"
                class="size-full border-0"
                :title="`Peta lokasi ${label}`"
                loading="lazy"
                referrerpolicy="no-referrer"
                allowfullscreen
            />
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
                :href="externalUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-600 underline-offset-4 hover:underline"
            >
                Buka di Google Maps
                <ExternalLink
                    :size="15"
                    :stroke-width="1.5"
                    aria-hidden="true"
                />
            </a>
        </div>
    </div>
</template>
