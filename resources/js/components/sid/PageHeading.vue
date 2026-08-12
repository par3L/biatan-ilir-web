<script setup lang="ts">
/**
 * public page banner: breadcrumbs, heading and an optional lead paragraph over
 * a photograph of the village.
 *
 * the backdrop is layered rather than set as a css background so the browser
 * can treat it as an image — it gets `fetchpriority="high"` because it is the
 * largest thing above the fold on every public page, and lcp is budgeted
 * (nf-01).
 *
 * legibility does not depend on the photograph. the section paints brand-900
 * underneath and a gradient scrim on top, so the heading keeps its contrast on
 * a bright beach shot, on a dark forest one, and on no photograph at all —
 * which is what a viewer sees for the moment before the image arrives, or
 * forever if the file is missing.
 */
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { banner } from '@/lib/banners';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        breadcrumbs?: { label: string; href?: string }[];
        /** a path under `public/`; see `lib/banners.ts`. */
        image?: string | null;
    }>(),
    { image: banner.default },
);
</script>

<template>
    <!-- `screen-section`, like every other band on the public site: one screen
         from tablet up, natural height on a phone. the photograph is the reason
         it earns the space — a banner this size is the page's first impression
         of the village.

         two things keep a full-height banner from reading as a dead end. the
         content is centred with `my-auto` on the child rather than
         `justify-center` on the section, so it stays centred no matter which
         min-height wins the cascade; and a scroll cue sits at the bottom edge,
         because the content below the fold is the reason people came. -->
    <section
        class="relative isolate screen-section overflow-hidden border-b border-brand-900/30 bg-brand-900"
    >
        <img
            v-if="image"
            :src="image"
            alt=""
            aria-hidden="true"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 -z-10 size-full object-cover"
        />

        <!-- the scrim. two stops rather than a flat wash so the photograph is
             still readable as a place on the left, where the text sits, while
             the right stays open. -->
        <div
            class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-900/92 via-brand-900/80 to-brand-900/55"
            aria-hidden="true"
        />
        <div
            class="absolute inset-0 -z-10 bg-motif opacity-[0.08]"
            aria-hidden="true"
        />

        <div
            class="relative mx-auto my-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 sm:py-12 md:py-16"
        >
            <nav v-if="breadcrumbs?.length" aria-label="Remah roti">
                <ol
                    class="flex flex-wrap items-center gap-1 text-body-sm text-paper/75"
                >
                    <!-- `py-1` on each crumb, not for looks: a breadcrumb link
                         is 22px tall at this font size, and these are the main
                         way back on a phone. the padding lifts the tap target
                         over the 24px wcag 2.5.8 floor without moving the text. -->
                    <li class="flex items-center gap-1">
                        <Link
                            href="/"
                            class="inline-block py-1 hover:text-paper hover:underline"
                            >Beranda</Link
                        >
                        <ChevronRight
                            :size="14"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </li>
                    <li
                        v-for="(item, index) in breadcrumbs"
                        :key="item.label"
                        class="flex items-center gap-1"
                    >
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            class="inline-block py-1 hover:text-paper hover:underline"
                        >
                            {{ item.label }}
                        </Link>
                        <span
                            v-else
                            class="font-medium break-words text-paper"
                            >{{ item.label }}</span
                        >
                        <ChevronRight
                            v-if="index < breadcrumbs.length - 1"
                            :size="14"
                            :stroke-width="1.5"
                            aria-hidden="true"
                        />
                    </li>
                </ol>
            </nav>

            <!-- the h1 token is 36px, which is oversized next to a 360px phone
                 screen; step it down one notch below sm and let the token take
                 over from tablet up. break-words because a title can be an
                 article headline typed by an editor. -->
            <h1
                class="mt-4 max-w-3xl font-heading text-[1.75rem] leading-[1.2] font-bold tracking-[-0.02em] break-words text-paper sm:text-h1"
            >
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="mt-3 measure text-body break-words text-paper/85 sm:mt-4 sm:text-body-lg"
            >
                {{ description }}
            </p>

            <slot />
        </div>

        <!-- scroll cue. only from md up, because that is where the banner is a
             whole screen tall and the content below it is out of sight; on a
             phone the next section is already peeking through.

             `aria-hidden` and no tab stop: it is a hint for the eye, and the
             content below is reachable by scrolling, by keyboard and by the
             skip link regardless. `motion-safe` so it does not animate for
             somebody who asked the system for less movement. -->
        <div
            class="pointer-events-none absolute inset-x-0 bottom-5 hidden justify-center md:flex"
            aria-hidden="true"
        >
            <ChevronDown
                :size="26"
                :stroke-width="1.5"
                class="text-paper/70 motion-safe:animate-bounce"
            />
        </div>
    </section>
</template>
