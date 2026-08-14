<script setup lang="ts">
import { Deferred, Head, Link, router, usePage } from '@inertiajs/vue3';
import { BadgeCheck, CircleAlert, FileText } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';
import EmptyState from '@/components/sid/EmptyState.vue';
import Pagination from '@/components/sid/Pagination.vue';
import ReasonModal from '@/components/sid/ReasonModal.vue';
import SkeletonList from '@/components/sid/SkeletonList.vue';
import StatusChip from '@/components/sid/StatusChip.vue';
import type { Paginated, Tone } from '@/types/sid';

type Account = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    nik: string;
    role: string;
    is_rt: boolean;
    rt_area: string | null;
    status: string;
    status_label: string;
    tone: Tone;
    linked: boolean;
    resident: string | null;
    has_id_card: boolean;
    registered: string | null;
    matches_register: boolean;
};

defineProps<{
    // deferred, so absent while the shell renders.
    accounts?: Paginated<Account>;
    filter: { status: string };
    canAssignRt: boolean;
    pendingCount: number;
}>();

const rejectId = ref<number | null>(null);
const processing = ref(false);

/**
 * the server's reason for refusing a verification.
 *
 * read straight off the shared error bag rather than through `useForm`: these
 * actions are bare `router.post` calls with no form state of their own, so
 * there is no form-scoped errors object to read from.
 */
const accountError = computed(
    () => (usePage().props.errors as Record<string, string>)?.account ?? '',
);

function pickStatus(status: string): void {
    router.get(
        '/staff/accounts',
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function verify(id: number): void {
    processing.value = true;
    router.post(
        `/staff/accounts/${id}/verify`,
        {},
        {
            preserveScroll: true,
            onFinish: () => (processing.value = false),
        },
    );
}

function reject(reason: string): void {
    if (rejectId.value === null) {
        return;
    }

    processing.value = true;
    router.post(
        `/staff/accounts/${rejectId.value}/reject`,
        { reason },
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
                rejectId.value = null;
            },
        },
    );
}

/** appoint the account as ketua rt, or dismiss it back to a plain citizen. */
function toggleRt(id: number): void {
    processing.value = true;
    router.post(
        `/staff/accounts/${id}/rt-role`,
        {},
        {
            preserveScroll: true,
            onFinish: () => (processing.value = false),
        },
    );
}

const TABS = [
    { value: 'pending_verification', label: 'Menunggu' },
    { value: 'active', label: 'Aktif' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'all', label: 'Semua' },
];
</script>

<template>
    <Head title="Verifikasi Akun Warga" />

    <div class="space-y-6">
        <DashboardHeader
            title="Verifikasi akun warga"
            description="Cocokkan data pendaftar dengan basis data kependudukan sebelum akun dapat mengirim pengajuan."
        />

        <!-- the refusal from the server.
             verify() answers with `withErrors(['account' => ...])` when the
             registrant's nik is not in the population register, and this page
             used to render nothing at all for it: an operator pressed
             "Verifikasi", the page blinked, and the account stayed pending with
             no reason given anywhere on screen. the message already explains
             what to do — add the resident first, or reject with a reason — so
             it only ever needed somewhere to appear. -->
        <div
            v-if="accountError"
            class="flex gap-3 rounded-card border border-destructive/30 bg-destructive/5 p-4"
            role="alert"
        >
            <CircleAlert
                :size="20"
                :stroke-width="1.5"
                class="mt-0.5 shrink-0 text-destructive"
                aria-hidden="true"
            />
            <div class="min-w-0">
                <p class="text-body-sm font-semibold text-ink-900">
                    Akun belum dapat diverifikasi
                </p>
                <p class="mt-1 text-body-sm break-words text-ink-700">
                    {{ accountError }}
                </p>
                <Link
                    href="/staff/residents/new"
                    class="mt-2 inline-block py-1 text-body-sm font-semibold text-brand-700 hover:underline"
                >
                    Tambahkan data warga
                </Link>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="tab in TABS"
                :key="tab.value"
                type="button"
                class="inline-flex h-11 items-center gap-2 rounded-full border px-4 text-body-sm font-medium transition-colors duration-150 sm:h-9"
                :class="
                    filter.status === tab.value
                        ? 'border-brand-600 bg-brand-600 text-paper'
                        : 'border-line-300 bg-white text-ink-700 hover:border-brand-500'
                "
                @click="pickStatus(tab.value)"
            >
                {{ tab.label }}
                <span
                    v-if="tab.value === 'pending_verification' && pendingCount"
                    class="rounded-full bg-cta-600 px-1.5 text-xs font-semibold text-cta-ink tabular"
                >
                    {{ pendingCount }}
                </span>
            </button>
        </div>

        <Deferred data="accounts">
            <template #fallback>
                <SkeletonList
                    :rows="6"
                    :columns="3"
                    label="Memuat akun warga"
                />
            </template>

            <template v-if="accounts">
                <div v-if="accounts.data.length" class="space-y-3">
                    <article
                        v-for="a in accounts.data"
                        :key="a.id"
                        class="rounded-card border border-line-200 bg-white p-5"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-h4 text-ink-900">
                                        {{ a.name }}
                                    </h2>
                                    <StatusChip
                                        :label="a.status_label"
                                        :tone="a.tone"
                                        size="sm"
                                    />
                                    <span
                                        v-if="a.is_rt"
                                        class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700"
                                    >
                                        Ketua RT{{
                                            a.rt_area ? ` · ${a.rt_area}` : ''
                                        }}
                                    </span>
                                </div>
                                <p
                                    class="mt-1 text-body-sm text-ink-500 tabular"
                                >
                                    NIK {{ a.nik }} · {{ a.email
                                    }}<span v-if="a.phone">
                                        · {{ a.phone }}</span
                                    >
                                </p>
                                <p class="mt-0.5 text-body-sm text-ink-500">
                                    Mendaftar {{ a.registered }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="
                                            a.matches_register
                                                ? 'bg-state-valid-bg text-state-valid-fg'
                                                : 'bg-state-review-bg text-state-review-fg'
                                        "
                                    >
                                        <BadgeCheck
                                            v-if="a.matches_register"
                                            :size="13"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        <CircleAlert
                                            v-else
                                            :size="13"
                                            :stroke-width="2"
                                            aria-hidden="true"
                                        />
                                        {{
                                            a.matches_register
                                                ? 'NIK cocok dengan data warga'
                                                : 'NIK tidak ditemukan di data warga'
                                        }}
                                    </span>
                                    <span
                                        v-if="a.has_id_card"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-surface-100 px-2.5 py-1 text-xs font-semibold text-ink-600"
                                    >
                                        <FileText
                                            :size="13"
                                            :stroke-width="1.5"
                                            aria-hidden="true"
                                        />
                                        Ada foto KTP
                                    </span>
                                </div>
                            </div>

                            <div
                                v-if="a.status === 'pending_verification'"
                                class="flex shrink-0 gap-2"
                            >
                                <button
                                    type="button"
                                    :disabled="processing"
                                    class="inline-flex h-11 items-center rounded-md bg-brand-600 px-4 font-semibold text-paper hover:bg-brand-700 disabled:opacity-60 sm:h-10"
                                    @click="verify(a.id)"
                                >
                                    Verifikasi & aktifkan
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-11 items-center rounded-md border border-line-300 px-4 font-semibold text-destructive hover:bg-state-reject-bg sm:h-10"
                                    @click="rejectId = a.id"
                                >
                                    Tolak
                                </button>
                            </div>

                            <!-- Appoint or dismiss a Ketua RT (verified accounts only) -->
                            <div
                                v-else-if="canAssignRt && a.status === 'active'"
                                class="flex shrink-0 flex-col items-end gap-1"
                            >
                                <button
                                    type="button"
                                    :disabled="
                                        processing || (!a.is_rt && !a.rt_area)
                                    "
                                    class="inline-flex h-11 items-center rounded-md border px-4 font-semibold transition-colors duration-150 disabled:opacity-50 sm:h-10"
                                    :class="
                                        a.is_rt
                                            ? 'border-line-300 text-ink-700 hover:bg-surface-50'
                                            : 'border-brand-600 text-brand-700 hover:bg-brand-50'
                                    "
                                    @click="toggleRt(a.id)"
                                >
                                    {{
                                        a.is_rt
                                            ? 'Cabut peran Ketua RT'
                                            : 'Jadikan Ketua RT'
                                    }}
                                </button>
                                <p
                                    v-if="!a.is_rt && !a.rt_area"
                                    class="max-w-[14rem] text-right text-xs text-ink-400"
                                >
                                    Perlu tertaut ke data warga ber-RT lebih
                                    dulu.
                                </p>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="Tidak ada akun pada tampilan ini"
                    icon="users"
                />

                <Pagination
                    :links="accounts.links"
                    :from="accounts.from"
                    :to="accounts.to"
                    :total="accounts.total"
                />
            </template>
        </Deferred>
    </div>

    <ReasonModal
        :open="rejectId !== null"
        title="Tolak pendaftaran"
        description="Alasan disampaikan kepada pendaftar agar dapat diperbaiki."
        label="Alasan penolakan"
        button="Tolak pendaftaran"
        variant="reject"
        :min-length="20"
        :processing="processing"
        @close="rejectId = null"
        @submit="reject"
    />
</template>
