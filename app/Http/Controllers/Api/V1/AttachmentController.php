<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadAttachmentRequest;
use App\Http\Resources\Api\V1\AttachmentResource;
use App\Models\Attachment;
use App\Models\Submission;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * supporting-document upload, download and removal over json (srs m-05).
 *
 * files live on the private disk, outside the web root. there is no public url
 * to an identity document: every read is streamed through {@see self::download}
 * after a policy check, and marked no-store so it does not linger in a cache.
 */
class AttachmentController extends Controller
{
    private const DIRECTORY = 'attachments';

    public function __construct(private readonly AuditLogger $audit) {}

    public function store(UploadAttachmentRequest $request, Submission $submission): JsonResponse
    {
        $this->authorize('create', [Attachment::class, $submission]);

        $file = $request->file('file');
        $requirementId = (int) $request->validated()['requirement_id'];

        $path = $file->store(self::DIRECTORY.'/'.$submission->id, 'local');

        if ($path === false) {
            return response()->json([
                'message' => 'Berkas gagal disimpan. Coba unggah kembali.',
                'errors' => ['file' => ['Berkas gagal disimpan. Coba unggah kembali.']],
            ], 422);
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
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'file_hash' => hash_file('sha256', Storage::disk('local')->path($path)) ?: null,
            'uploaded_by_id' => $request->user()->id,
        ]);

        $this->audit->log('attachment.upload', $attachment, "Berkas diunggah untuk pengajuan {$submission->ticket_no} melalui API.");

        return (new AttachmentResource($attachment->load('requirement')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * stream a document to someone entitled to see it.
     */
    public function download(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $this->audit->logDataAccess(
            $attachment,
            "Membuka berkas {$attachment->original_name} pada pengajuan {$attachment->submission->ticket_no} melalui API.",
        );

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Attachment $attachment): JsonResponse
    {
        $this->authorize('delete', $attachment);

        $this->audit->log('attachment.delete', $attachment, "Berkas {$attachment->original_name} dihapus pemohon melalui API.");
        $this->deleteFile($attachment);

        return response()->json(['message' => 'Berkas dihapus.']);
    }

    private function deleteFile(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }
}
