<script setup lang="ts">
/**
 * a single resident's profile within the ketua rt's own rt (srs §3.1).
 *
 * view-only, nik masked. the server has already confirmed this resident falls
 * inside the leader's rt before rendering.
 */
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import DashboardHeader from '@/components/sid/DashboardHeader.vue';

defineProps<{
    resident: {
        name: string;
        nik: string;
        birth_place: string | null;
        birth_date: string | null;
        age: number | null;
        gender: string;
        religion: string | null;
        education: string | null;
        occupation: string | null;
        marital_status: string | null;
        family_relationship: string | null;
        address: string;
        family_card_no: string | null;
        household:
            | {
                  name: string;
                  relationship: string | null;
                  age: number | null;
              }[]
            | null;
    };
}>();

const FIELDS: { label: string; key: keyof ResidentInfo }[] = [
    { label: 'NIK', key: 'nik' },
    { label: 'Tempat lahir', key: 'birth_place' },
    { label: 'Tanggal lahir', key: 'birth_date' },
    { label: 'Jenis kelamin', key: 'gender' },
    { label: 'Agama', key: 'religion' },
    { label: 'Pendidikan', key: 'education' },
    { label: 'Pekerjaan', key: 'occupation' },
    { label: 'Status perkawinan', key: 'marital_status' },
    { label: 'Hubungan keluarga', key: 'family_relationship' },
    { label: 'No. Kartu Keluarga', key: 'family_card_no' },
    { label: 'Alamat', key: 'address' },
];

type ResidentInfo = {
    nik: string;
    birth_place: string | null;
    birth_date: string | null;
    gender: string;
    religion: string | null;
    education: string | null;
    occupation: string | null;
    marital_status: string | null;
    family_relationship: string | null;
    family_card_no: string | null;
    address: string;
};
</script>

<template>
    <Head :title="resident.name" />

    <div class="mx-auto max-w-3xl space-y-6">
        <Link
            href="/rt/residents"
            class="inline-flex items-center gap-1.5 text-body-sm font-medium text-ink-500 hover:text-brand-700"
        >
            <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
            Kembali ke data warga
        </Link>

        <DashboardHeader
            :title="resident.name"
            :description="
                resident.age !== null ? `${resident.age} tahun` : undefined
            "
        />

        <dl
            class="grid grid-cols-1 gap-x-8 gap-y-4 rounded-card border border-line-200 bg-white p-6 sm:grid-cols-2"
        >
            <div v-for="field in FIELDS" :key="field.label">
                <dt class="text-body-sm text-ink-500">{{ field.label }}</dt>
                <dd class="mt-0.5 text-body font-medium text-ink-900">
                    {{
                        (resident as unknown as ResidentInfo)[field.key] ?? '–'
                    }}
                </dd>
            </div>
        </dl>

        <section v-if="resident.household && resident.household.length">
            <h2 class="text-h4 text-ink-900">Anggota keluarga</h2>
            <div
                class="mt-3 overflow-hidden rounded-card border border-line-200 bg-white"
            >
                <ul class="divide-y divide-line-200">
                    <li
                        v-for="(member, index) in resident.household"
                        :key="index"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <div>
                            <p class="text-body font-medium text-ink-900">
                                {{ member.name }}
                            </p>
                            <p class="text-body-sm text-ink-500">
                                {{ member.relationship ?? 'Anggota' }}
                            </p>
                        </div>
                        <span class="text-body-sm text-ink-500 tabular">
                            {{ member.age !== null ? `${member.age} th` : '–' }}
                        </span>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>
