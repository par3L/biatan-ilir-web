<script setup lang="ts">
/**
 * placeholder for a list of records while its data is still in flight.
 *
 * shaped to match what actually replaces it, so the page does not jump when the
 * real rows arrive: a stack of cards on a phone and a bordered table body from
 * `md` up, which is the same responsive pair every list in this dashboard uses.
 *
 * the whole block is one `status` region with a single label. announcing "memuat
 * data" once is useful; announcing forty placeholder cells is not, so the
 * placeholders themselves are hidden from assistive technology.
 */
import Skeleton from '@/components/sid/Skeleton.vue';

withDefaults(
    defineProps<{
        /** how many placeholder rows to draw. match the page's per-page size. */
        rows?: number;
        /** columns in the desktop table. */
        columns?: number;
        /** show a leading thumbnail block, for content lists. */
        thumbnail?: boolean;
        /** accessible description of what is loading. */
        label?: string;
    }>(),
    { rows: 6, columns: 4, thumbnail: false, label: 'Memuat data' },
);
</script>

<template>
    <div role="status" :aria-label="label" aria-busy="true">
        <span class="sr-only">{{ label }}…</span>

        <!-- phone: a card per record -->
        <ul class="space-y-3 md:hidden">
            <li
                v-for="row in rows"
                :key="`c-${row}`"
                class="rounded-card border border-line-200 bg-white p-4"
            >
                <div class="flex items-start gap-3">
                    <Skeleton
                        v-if="thumbnail"
                        width="w-20 shrink-0"
                        height="h-14"
                    />
                    <div class="min-w-0 flex-1 space-y-2">
                        <Skeleton width="w-2/3" height="h-4" />
                        <Skeleton width="w-1/2" height="h-3" />
                    </div>
                    <Skeleton width="w-16 shrink-0" height="h-6" />
                </div>
                <div class="mt-3 border-t border-line-200 pt-3">
                    <Skeleton width="w-1/3" height="h-3" />
                </div>
            </li>
        </ul>

        <!-- tablet and desktop: the table body -->
        <div
            class="hidden overflow-hidden rounded-card border border-line-200 bg-white md:block"
        >
            <div class="border-b border-line-200 bg-surface-50 px-4 py-3">
                <div class="flex items-center gap-4">
                    <Skeleton
                        v-for="col in columns"
                        :key="`h-${col}`"
                        width="flex-1"
                        height="h-3"
                    />
                </div>
            </div>
            <div class="divide-y divide-line-200">
                <div v-for="row in rows" :key="`r-${row}`" class="px-4 py-4">
                    <div class="flex items-center gap-4">
                        <Skeleton
                            v-if="thumbnail"
                            width="w-16 shrink-0"
                            height="h-11"
                        />
                        <Skeleton
                            v-for="col in columns"
                            :key="`rc-${row}-${col}`"
                            :width="col === 1 ? 'flex-[2]' : 'flex-1'"
                            height="h-4"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- the pagination bar keeps its space so the page height is stable -->
        <div
            class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-line-200 pt-4"
        >
            <Skeleton width="w-40" height="h-4" />
            <Skeleton width="w-48" height="h-9" />
        </div>
    </div>
</template>
