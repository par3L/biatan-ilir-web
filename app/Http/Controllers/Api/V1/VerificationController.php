<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\VerificationResource;
use App\Models\IssuedDocument;
use Illuminate\Http\JsonResponse;

/**
 * Public letter verification by QR token (SRS F-04.13).
 *
 * The token is unguessable and the response carries no full personal data, so
 * the endpoint is safe to expose without authentication. It is nonetheless rate
 * limited to blunt any attempt to probe tokens in bulk.
 */
class VerificationController extends Controller
{
    public function show(string $token): JsonResponse|VerificationResource
    {
        $document = IssuedDocument::query()
            ->with('submission.letterType:id,name', 'submission.resident:id,name', 'submission.applicant:id,name')
            ->where('qr_token', $token)
            ->first();

        if ($document === null) {
            return response()->json([
                'valid' => false,
                'message' => 'Surat tidak ditemukan. Periksa kembali kode QR atau tautan verifikasi.',
            ], 404);
        }

        return new VerificationResource($document);
    }
}
