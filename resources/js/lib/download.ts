/**
 * post a form and save whatever comes back as a file.
 *
 * inertia cannot carry a download. it treats every response as a json page
 * object, so a spreadsheet body would be discarded and the operator would be
 * left staring at an unchanged screen. the request therefore goes out as a
 * plain fetch, and the two outcomes an operator can actually hit are handled
 * here: a 422 with field errors, and a file.
 *
 * laravel is told this is an xhr call so it answers a failed validation with
 * json rather than a redirect, and csrf is taken from the XSRF-TOKEN cookie
 * laravel already sets — the same token inertia itself sends.
 */

export type DownloadFailure = { field: string; message: string };

function csrfToken(): string {
    const match = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * pull the server's filename out of Content-Disposition.
 *
 * the header is what names the file on the operator's machine, so a wrong
 * guess here is the difference between "data-warga-20260811.xlsx" and
 * "download". both the plain and the RFC 5987 (`filename*=`) forms are read.
 */
function filenameFrom(response: Response, fallback: string): string {
    const header = response.headers.get('Content-Disposition') ?? '';

    const encoded = /filename\*=UTF-8''([^;]+)/i.exec(header);

    if (encoded) {
        try {
            return decodeURIComponent(encoded[1]);
        } catch {
            // a malformed header is not worth failing the download over.
        }
    }

    const plain = /filename="?([^";]+)"?/i.exec(header);

    return plain ? plain[1] : fallback;
}

function save(blob: Blob, filename: string): void {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    document.body.append(link);
    link.click();
    link.remove();

    // revoked on the next tick: revoking synchronously can cancel the download
    // in some browsers before it has read the blob.
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/**
 * @param fields values to send; empty and undefined ones are dropped so an
 *               unset filter never reaches the server as an empty string.
 * @returns null when the file was saved, or the first validation error.
 */
export async function postDownload(
    url: string,
    fields: Record<string, string | undefined>,
    fallbackFilename = 'unduhan',
): Promise<DownloadFailure | null> {
    const body = new FormData();

    for (const [key, value] of Object.entries(fields)) {
        if (value !== undefined && value !== '') {
            body.append(key, value);
        }
    }

    let response: Response;

    try {
        response = await fetch(url, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': csrfToken(),
            },
        });
    } catch {
        return {
            field: '',
            message:
                'Tidak dapat menghubungi server. Periksa koneksi lalu coba lagi.',
        };
    }

    if (response.status === 422) {
        const payload = (await response.json()) as {
            errors?: Record<string, string[]>;
            message?: string;
        };
        const [field, messages] = Object.entries(payload.errors ?? {})[0] ?? [];

        return {
            field: field ?? '',
            message:
                messages?.[0] ??
                payload.message ??
                'Data yang dikirim belum lengkap.',
        };
    }

    if (response.status === 419) {
        return {
            field: '',
            message:
                'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.',
        };
    }

    if (!response.ok) {
        return {
            field: '',
            message: `Unduhan gagal (${response.status}). Coba lagi beberapa saat lagi.`,
        };
    }

    save(await response.blob(), filenameFrom(response, fallbackFilename));

    return null;
}
