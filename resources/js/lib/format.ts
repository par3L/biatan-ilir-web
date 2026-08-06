/**
 * indonesian number and date formatting (srs nf-22).
 *
 * dates read `21 Juli 2026` and numbers `1.250.000`. the server already
 * formats most values; these helpers cover what the client computes itself.
 */

const NUMBER = new Intl.NumberFormat('id-ID');

export function formatNumber(
    value: number | string | null | undefined,
): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const num =
        typeof value === 'string' ? Number(value.replace(/\./g, '')) : value;

    return Number.isFinite(num) ? NUMBER.format(num) : String(value);
}

export function formatDate(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }

    const value = new Date(iso);

    return Number.isNaN(value.getTime())
        ? '—'
        : new Intl.DateTimeFormat('id-ID', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          }).format(value);
}

/** "3 hari kerja" / "1 hari kerja" */
export function workingDays(count: number): string {
    return `${formatNumber(count)} hari kerja`;
}

export function initials(name: string): string {
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0).toUpperCase())
        .join('');
}
