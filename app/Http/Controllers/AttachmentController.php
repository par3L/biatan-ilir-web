<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttachmentStatus;
use App\Http\Requests\UploadAttachmentRequest;
use App\Models\Attachment;
use App\Models\Submission;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * upload, preview and removal of supporting documents (srs m-05).
 *
 * files are written to the private disk (`storage/app/private`), which is
 * outside the web root. there is no public url to a ktp scan: every read is
 * streamed through {@see self::show()} after a policy check, and the response
 * is marked no-store so it does not linger in a shared browser cache.
 */
class AttachmentController extends Controller
{
    private const DIRECTORY = 'attachments';

    /**
     * content types an attachment may be handed back to a browser as.
     *
     * the browser sends its own content-type with an upload, and it used to be
     * stored and echoed straight back on download. that was exploitable: upload
     * a genuine png whose bytes also read as html, declare the part
     * `text/html`, and the file came back as an html document on our own
     * origin — so it ran as script in the session of the operator who opened it
     * to verify it. `nosniff` does not help there, because the type we declared
     * was the attacker's to begin with.
     *
     * the type is now read from the file's own bytes on upload, and on the way
     * out it must still be one of these to be served inline. anything else —
     * including rows written before this list existed — is forced to download
     * as an opaque byte stream, which a browser will not execute.
     */
    private const INLINE_TYPES = ['image/jpeg', 'image/png', 'application/pdf'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function store(UploadAttachmentRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('create', [Attachment::class, $submission]);

        $file = $request->file('file');
        $requirementId = (int) $request->validated()['requirement_id'];

        $path = $file->store(self::DIRECTORY.'/'.$submission->id, 'local');

        if ($path === false) {
            return back()->withErrors(['file' => 'Berkas gagal disimpan. Coba unggah kembali.']);
        }

        // replacing a requirement removes the previous file, so an old rejected
        // scan is not left behind on disk.
        $submission->attachments()
            ->where('requirement_id', $requirementId)
            ->get()
            ->each(fn (Attachment $old) => $this->deleteFile($old));

        $attachment = $submission->attachments()->create([
            'requirement_id' => $requirementId,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'disk' => 'local',
            // guessed from the stored bytes, never from what the browser
            // claimed the file was. see self::INLINE_TYPES.
            'mime_type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'file_hash' => hash_file('sha256', Storage::disk('local')->path($path)) ?: null,
            'uploaded_by_id' => $request->user()->id,
        ]);

        $this->audit->log('attachment.upload', $attachment, "Berkas diunggah untuk pengajuan {$submission->ticket_no}.");
        $this->toast('Berkas berhasil diunggah.');

        return back();
    }

    /**
     * stream a document to someone entitled to see it.
     */
    public function show(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $this->audit->logDataAccess(
            $attachment,
            "Membuka berkas {$attachment->original_name} pada pengajuan {$attachment->submission->ticket_no}.",
        );

        // an unrecognised type is never rendered, only downloaded.
        $inline = in_array($attachment->mime_type, self::INLINE_TYPES, true);

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            $attachment->original_name,
            [
                'Content-Type' => $inline ? $attachment->mime_type : 'application/octet-stream',
                'Cache-Control' => 'no-store, private',
                // never let a browser render an upload as an inline document in
                // our own origin unless we are certain of the type.
                'X-Content-Type-Options' => 'nosniff',
            ],
            $inline
                ? ResponseHeaderBag::DISPOSITION_INLINE
                : ResponseHeaderBag::DISPOSITION_ATTACHMENT,
        );
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        $this->audit->log('attachment.delete', $attachment, "Berkas {$attachment->original_name} dihapus pemohon.");
        $this->deleteFile($attachment);

        $this->toast('Berkas dihapus.', 'info');

        return back();
    }

    /**
     * mark an attachment as acceptable or in need of replacement (f-05.6).
     */
    public function mark(Attachment $attachment, AttachmentStatus $status, ?string $note = null): void
    {
        $attachment->update(['verification_status' => $status, 'note' => $note]);
    }

    private function deleteFile(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }
}
