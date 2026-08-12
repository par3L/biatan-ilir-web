<script setup lang="ts">
/**
 * the printable letter (srs f-04.9).
 *
 * rendered with no application chrome so print reproduces an official document:
 * kop surat, body, signature block and the verification qr. the citizen prints
 * or saves as pdf from the browser.
 */
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import type { VillageIdentity } from '@/types/sid';

const props = withDefaults(
    defineProps<{
        letter: {
            // null in draft mode: these only exist once an official signs.
            letter_no: string | null;
            type: string;
            body: string;
            issued_date: string | null;
            valid_until: string | null;
            signer_name: string | null;
            signer_position: string | null;
            hash: string | null;
            valid: boolean;
            verification_url: string | null;
            qr: string | null;
        };
        village: VillageIdentity;
        /** true when this is the applicant's pre-signature preview. */
        draft?: boolean;
        ticket_no?: string | null;
    }>(),
    { draft: false, ticket_no: null },
);

type Block =
    | { kind: 'fields'; rows: { label: string; value: string }[] }
    | { kind: 'text'; paragraphs: string[] };

/**
 * split the letter body into paragraphs and identity tables.
 *
 * the office's templates lay the identity out the way a typist does in word —
 * `Nama<tab><tab>: Ahmad Ridwan` — trusting tab stops to line the colons into a
 * column. that does not survive the web: tab stops are multiples of a space's
 * width, so in a proportional font each label consumes a different number of
 * stops and the colons scatter. so the lines are parsed back into label/value
 * pairs and laid out on a grid, which lines up exactly whatever the font does.
 * anything that is not a `label<tab>: value` line stays a plain paragraph.
 */
const blocks = computed<Block[]>(() => {
    const out: Block[] = [];
    let rows: { label: string; value: string }[] = [];
    let lines: string[] = [];

    const flushRows = (): void => {
        if (rows.length > 0) {
            out.push({ kind: 'fields', rows });
            rows = [];
        }
    };
    const flushLines = (): void => {
        const paragraphs = lines
            .join('\n')
            .split(/\n{2,}/)
            .map((p) => p.trim())
            .filter((p) => p !== '');

        if (paragraphs.length > 0) {
            out.push({ kind: 'text', paragraphs });
        }

        lines = [];
    };

    for (const line of props.letter.body.split('\n')) {
        const field = /^([^\t]+)\t+:\s*(.*)$/.exec(line);

        if (field) {
            flushLines();
            rows.push({ label: field[1].trim(), value: field[2].trim() });
        } else {
            flushRows();
            lines.push(line);
        }
    }

    flushRows();
    flushLines();

    return out;
});

function print(): void {
    window.print();
}
</script>

<template>
    <Head
        :title="
            draft
                ? `Pratinjau surat ${ticket_no ?? ''}`
                : `Surat ${letter.letter_no}`
        "
    />

    <div class="min-h-screen bg-surface-100 py-8">
        <!-- Toolbar (hidden on print) -->
        <div
            class="no-print mx-auto mb-6 flex max-w-[794px] flex-wrap items-center justify-between gap-3 px-4"
        >
            <!-- a link to the request, not `history.back()`: this page is
                 opened in a new tab, where there is no history to go back to
                 and the button did nothing at all. -->
            <Link
                :href="ticket_no ? `/submissions/${ticket_no}` : '/submissions'"
                class="inline-flex items-center gap-1.5 text-body-sm font-semibold text-brand-700 hover:underline"
            >
                <ArrowLeft :size="16" :stroke-width="1.5" aria-hidden="true" />
                Kembali ke pengajuan
            </Link>
            <button
                v-if="!draft"
                type="button"
                class="inline-flex h-11 items-center gap-2 rounded-md bg-brand-600 px-5 font-semibold text-paper hover:bg-brand-700"
                @click="print"
            >
                <Printer :size="18" :stroke-width="1.5" aria-hidden="true" />
                Unduh / Cetak PDF
            </button>
        </div>

        <!-- Draft notice: says plainly that this is not yet a valid letter, and
             is hidden on print so it never becomes part of the document. -->
        <div v-if="draft" class="no-print mx-auto mb-6 max-w-[794px] px-4">
            <div
                class="flex items-start gap-3 rounded-card border border-state-review-fg/25 bg-state-review-bg p-4"
            >
                <TriangleAlert
                    :size="20"
                    :stroke-width="1.5"
                    class="mt-0.5 shrink-0 text-state-review-fg"
                    aria-hidden="true"
                />
                <div>
                    <p class="text-body font-semibold text-ink-900">
                        Ini baru pratinjau, belum surat resmi
                    </p>
                    <p class="mt-1 text-body-sm text-ink-700">
                        Beginilah surat Anda akan tampak setelah disetujui.
                        Nomor surat, tanda tangan pejabat, dan kode QR baru
                        muncul setelah ditandatangani. Periksa data Anda di
                        bawah — bila ada yang keliru, hubungi kantor kampung
                        sebelum surat ditandatangani.
                    </p>
                </div>
            </div>
        </div>

        <!-- Sheet.
             the sheet keeps a4 proportions on screen, but the 64px margins are
             a paper measurement: on a 360px phone they ate a third of the width
             and pushed the signature block off-screen. print is unaffected —
             the @media print rule in app.css drops this padding entirely and
             uses the @page margins instead. -->
        <div
            class="print-sheet relative mx-auto max-w-[794px] bg-white px-6 py-8 text-[15px] leading-relaxed text-black shadow-md sm:px-[64px] sm:py-[56px]"
        >
            <!-- watermark across the draft sheet. it stays on print on purpose:
                 if someone prints the preview anyway, the paper must still say
                 it is not a valid letter. -->
            <div
                v-if="draft"
                class="pointer-events-none absolute inset-0 flex items-center justify-center overflow-hidden"
                aria-hidden="true"
            >
                <span
                    class="rotate-[-30deg] font-heading text-[clamp(2rem,12vw,5rem)] font-extrabold tracking-widest text-black/[0.07] uppercase"
                >
                    Belum ditandatangani
                </span>
            </div>
            <!-- Kop surat -->
            <header
                class="flex items-center gap-5 border-b-[3px] border-black pb-4"
            >
                <!-- the kabupaten berau emblem, as on the office's own kop
                     surat. the raster is ~60KB; the source svg is 4.5MB. -->
                <img
                    src="/logo_berau.webp"
                    alt=""
                    width="430"
                    height="512"
                    class="size-20 shrink-0 object-contain"
                />
                <div class="flex-1 text-center">
                    <p class="text-[15px] font-semibold uppercase">
                        Pemerintah Kabupaten {{ village.regency }}
                    </p>
                    <p class="text-[15px] font-semibold uppercase">
                        Kecamatan {{ village.district }}
                    </p>
                    <p
                        class="font-heading text-[26px] font-extrabold uppercase"
                    >
                        Kampung {{ village.village_name }}
                    </p>
                    <!-- address only. the office's own letterhead carries no
                         phone or email line, and a letter that states contact
                         details the paper original does not is a letter that
                         does not match its source. both are still on the portal
                         contact page, where a citizen looks for them. -->
                    <p class="mt-1 text-[12px]">
                        Alamat : {{ village.office_address }}
                    </p>
                </div>
            </header>

            <!-- Title -->
            <div class="mt-6 text-center">
                <h1
                    class="font-heading text-[17px] font-bold uppercase underline underline-offset-4"
                >
                    {{ letter.type }}
                </h1>
                <p class="mt-1 text-[14px] tabular">
                    <template v-if="letter.letter_no">
                        Nomor: {{ letter.letter_no }}
                    </template>
                    <template v-else>
                        Nomor: (diberikan saat surat ditandatangani)
                    </template>
                </p>
            </div>

            <!-- Body: paragraphs as written, identity lines on a grid so the
                 colons and the values each sit in one column. see `blocks`. -->
            <div class="mt-6 space-y-3">
                <template v-for="(block, i) in blocks" :key="i">
                    <dl
                        v-if="block.kind === 'fields'"
                        class="grid grid-cols-[max-content_auto] gap-x-2 gap-y-1"
                    >
                        <template v-for="row in block.rows" :key="row.label">
                            <dt>{{ row.label }}</dt>
                            <dd>: {{ row.value }}</dd>
                        </template>
                    </dl>
                    <template v-else>
                        <p
                            v-for="(paragraph, j) in block.paragraphs"
                            :key="j"
                            class="whitespace-pre-line"
                        >
                            {{ paragraph }}
                        </p>
                    </template>
                </template>
            </div>

            <!-- Signature block -->
            <div class="mt-10 flex justify-end">
                <div class="w-full max-w-[280px] text-center text-[14px]">
                    <p>
                        {{ village.village_name }},
                        {{ letter.issued_date ?? '……………………' }}
                    </p>
                    <p>{{ letter.signer_position }}</p>

                    <!-- Drawn signature + QR (v1.0: TTE tergambar + QR) -->
                    <div
                        v-if="letter.qr"
                        class="mt-2 flex justify-center"
                        v-html="letter.qr"
                    />
                    <!-- draft: the space the signature will occupy, left empty
                         so the applicant can see it is not signed yet. -->
                    <div
                        v-else
                        class="mt-2 flex h-[150px] items-center justify-center"
                    >
                        <span class="text-[12px] text-black/40 italic">
                            Ruang tanda tangan &amp; kode QR
                        </span>
                    </div>

                    <p class="mt-2 font-semibold underline underline-offset-2">
                        {{ letter.signer_name ?? '……………………………' }}
                    </p>
                </div>
            </div>

            <!-- Verification footer -->
            <footer
                class="mt-10 border-t border-black/20 pt-3 text-[11px] text-black/70"
            >
                <template v-if="letter.verification_url">
                    <p>
                        Dokumen ini ditandatangani secara elektronik dan
                        dilengkapi kode QR. Pindai QR atau kunjungi
                        <span class="font-medium">{{
                            letter.verification_url
                        }}</span>
                        untuk memverifikasi keasliannya.
                    </p>
                    <p class="mt-1 tabular">Sidik dokumen: {{ letter.hash }}</p>
                </template>
                <p v-else>
                    Pratinjau ini belum memiliki kekuatan hukum. Surat resmi
                    beserta nomor, tanda tangan, dan kode QR akan terbit setelah
                    disetujui pejabat kampung.
                </p>
            </footer>
        </div>
    </div>
</template>
