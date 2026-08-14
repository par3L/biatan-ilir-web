<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Icon from '@/components/sid/Icon.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import SummaryCard from '@/components/sid/SummaryCard.vue';
import { useSessionStore } from '@/stores/session';
import type { SubmissionSummary, Tone } from '@/types/sid';

defineProps<{
    summary: { label: string; value: number; icon: string }[];
    recentSubmissions: SubmissionSummary[];
    recentContent?: {
        id: number;
        title: string;
        type_label: string;
        status: string;
        published: boolean;
        updated: string | null;
    }[];
    popularServices: {
        slug: string;
        name: string;
        description: string;
        icon: string;
        estimated_days: number;
        fee: string;
    }[];
    callToAction: {
        tone: Tone;
        title: string;
        message: string;
        link?: string;
        link_label?: string;
    } | null;
}>();

const session = useSessionStore();

/** staff publikasi get a content-oriented dashboard instead of the queue. */
const isPublikasi = computed(() => session.hasRole('publikasi'));

const ALERT_TONE: Record<string, string> = {
    review: 'border-state-review-fg/25 bg-state-review-bg',
    reject: 'border-state-reject-fg/25 bg-state-reject-bg',
    valid: 'border-state-valid-fg/25 bg-state-valid-bg',
    sent: 'border-state-sent-fg/25 bg-state-sent-bg',
    draft: 'border-line-200 bg-surface-50',
};
</script>

<template>
    <Head title="Dasbor" />

    <div class="space-y-8">
        <DashboardHeader
            :title="`Halo, ${session.user?.name?.split(' ')[0] ?? ''}`"
            :description="
                isPublikasi
                    ? 'Ringkasan konten portal kampung.'
                    : session.isStaff
                      ? 'Ringkasan pekerjaan pelayanan kampung hari ini.'
                      : 'Ringkasan pengajuan surat Anda.'
            "
        >
            <template #actions>
                <Link
                    v-if="!session.isStaff"
                    href="/submissions/new"
                    class="inline-flex h-11 items-center gap-2 rounded-md bg-cta-600 px-5 font-semibold text-cta-ink hover:bg-cta-700 hover:text-paper"
                >
                    Ajukan surat baru
                </Link>
            </template>
        </DashboardHeader>

        <!-- Single clear next action -->
        <div
            v-if="callToAction"
            class="rounded-card border p-5"
            :class="ALERT_TONE[callToAction.tone]"
        >
            <p class="text-body font-semibold text-ink-900">
                {{ callToAction.title }}
            </p>
            <p class="mt-1 text-body-sm text-ink-700">
                {{ callToAction.message }}
            </p>
            <Link
                v-if="callToAction.link"
                :href="callToAction.link"
                class="mt-3 inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-700 hover:underline"
            >
                {{ callToAction.link_label }}
                <ArrowRight :size="15" :stroke-width="1.5" aria-hidden="true" />
            </Link>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <SummaryCard
                v-for="item in summary"
                :key="item.label"
                :label="item.label"
                :value="item.value"
                :icon="item.icon"
            />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Recent content (Staff Publikasi) -->
            <section v-if="isPublikasi" class="min-w-0 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-h4 text-ink-900">Konten terbaru</h2>
                    <Link
                        href="/publikasi/content"
                        class="text-body-sm font-semibold text-brand-600 hover:underline"
                    >
                        Kelola konten
                    </Link>
                </div>

                <div
                    class="mt-4 overflow-hidden rounded-card border border-line-200 bg-white"
                >
                    <ul
                        v-if="(recentContent ?? []).length"
                        class="divide-y divide-line-200"
                    >
                        <li v-for="item in recentContent" :key="item.id">
                            <Link
                                :href="`/publikasi/content/${item.id}/edit`"
                                class="flex items-center gap-4 px-4 py-3.5 transition-colors duration-150 hover:bg-surface-50"
                            >
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-body font-medium text-ink-900"
                                    >
                                        {{ item.title }}
                                    </p>
                                    <p class="mt-0.5 text-body-sm text-ink-500">
                                        {{ item.type_label }} ·
                                        {{ item.updated }}
                                    </p>
                                </div>
                                <StatusChip
                                    :label="item.published ? 'Terbit' : 'Draf'"
                                    :tone="item.published ? 'valid' : 'draft'"
                                    :icon="
                                        item.published
                                            ? 'circle-check-big'
                                            : 'pencil'
                                    "
                                    size="sm"
                                />
                            </Link>
                        </li>
                    </ul>

                    <div v-else class="p-6">
                        <EmptyState
                            title="Belum ada konten"
                            message="Mulai dengan menulis berita atau menambah produk kampung."
                            icon="newspaper"
                        >
                            <Link
                                href="/publikasi/content/new"
                                class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                            >
                                Tulis konten
                            </Link>
                        </EmptyState>
                    </div>
                </div>
            </section>

            <!-- Recent requests (everyone else) -->
            <section v-else class="min-w-0 lg:col-span-2">
                <div class="flex items-center justify-between overflow-hidden">
                    <h2 class="text-h4 text-ink-900">
                        {{
                            session.isStaff
                                ? 'Pengajuan terbaru'
                                : 'Pengajuan saya terakhir'
                        }}
                    </h2>
                    <Link
                        :href="
                            session.isStaff ? '/staff/queue' : '/submissions'
                        "
                        class="inline-block py-1 text-body-sm font-semibold text-brand-600 hover:underline"
                    >
                        Lihat semua
                    </Link>
                </div>

                <div
                    class="mt-4 overflow-hidden rounded-card border border-line-200 bg-white"
                >
                    <ul
                        v-if="recentSubmissions.length"
                        class="divide-y divide-line-200"
                    >
                        <li
                            v-for="item in recentSubmissions"
                            :key="item.ticket_no"
                        >
                            <Link
                                :href="
                                    session.isStaff
                                        ? `/staff/queue/${item.ticket_no}`
                                        : `/submissions/${item.ticket_no}`
                                "
                                class="flex items-center gap-4 px-4 py-3.5 transition-colors duration-150 hover:bg-surface-50"
                            >
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-body font-medium text-ink-900"
                                    >
                                        {{ item.type }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-body-sm text-ink-500 tabular"
                                    >
                                        {{ item.ticket_no }}
                                        <span v-if="session.isStaff">
                                            · {{ item.applicant }}</span
                                        >
                                        <span> · {{ item.updated }}</span>
                                    </p>
                                </div>
                                <StatusChip
                                    :label="item.status_label"
                                    :tone="item.tone"
                                    :icon="item.icon"
                                    size="sm"
                                />
                            </Link>
                        </li>
                    </ul>

                    <div v-else class="p-6">
                        <EmptyState
                            title="Belum ada pengajuan"
                            :message="
                                session.isStaff
                                    ? 'Antrean masih kosong.'
                                    : 'Mulai dengan mengajukan surat pertama Anda.'
                            "
                            icon="files"
                        >
                            <Link
                                v-if="!session.isStaff"
                                href="/submissions/new"
                                class="inline-flex h-11 items-center rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                            >
                                Lihat katalog layanan
                            </Link>
                        </EmptyState>
                    </div>
                </div>
            </section>

            <!-- Popular services (citizens only) -->
            <section
                v-if="!session.isStaff && popularServices.length"
                class="min-w-0"
            >
                <h2 class="text-h4 text-ink-900">Layanan cepat</h2>
                <div class="mt-4 space-y-3">
                    <Link
                        v-for="service in popularServices"
                        :key="service.slug"
                        :href="`/submissions/new/${service.slug}`"
                        class="group flex items-center gap-3 rounded-card border border-line-200 bg-white p-4 transition-all duration-150 hover:border-brand-500 hover:shadow-sm"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"
                        >
                            <Icon :name="service.icon" :size="20" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-body font-medium text-ink-900"
                            >
                                {{ service.name }}
                            </p>
                            <p class="text-body-sm text-ink-500">
                                {{ service.estimated_days }} hari ·
                                {{ service.fee }}
                            </p>
                        </div>
                        <ArrowRight
                            :size="18"
                            :stroke-width="1.5"
                            class="shrink-0 text-brand-600 transition-transform group-hover:translate-x-1"
                            aria-hidden="true"
                        />
                    </Link>
                </div>
            </section>
        </div>
    </div>
</template>
