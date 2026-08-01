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
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Upload, preview and removal of supporting documents (SRS M-05).
 *
 * Files are written to the private disk (`storage/app/private`), which is
 * outside the web root. There is no public URL to a KTP scan: every read is
 * streamed through {@see self::show()} after a policy check, and the response
 * is marked no-store so it does not linger in a shared browser cache.
 */
class AttachmentController extends Controller
{
    private const DIRECTORY = 'attachments';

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

        // Replacing a requirement removes the previous file, so an old rejected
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
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'file_hash' => hash_file('sha256', Storage::disk('local')->path($path)) ?: null,
            'uploaded_by_id' => $request->user()->id,
        ]);

        $this->audit->log('attachment.upload', $attachment, "Berkas diunggah untuk pengajuan {$submission->ticket_no}.");
        $this->toast('Berkas berhasil diunggah.');

        return back();
    }

    /**
     * Stream a document to someone entitled to see it.
     */
    public function show(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $this->audit->logDataAccess(
            $attachment,
            "Membuka berkas {$attachment->original_name} pada pengajuan {$attachment->submission->ticket_no}.",
        );

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'no-store, private',
            // Never let a browser render an upload as an inline document in our
            // own origin unless we are certain of the type.
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
     * Mark an attachment as acceptable or in need of replacement (F-05.6).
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
