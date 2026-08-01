<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DocsController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\OfficialController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\StatisticController;
use App\Http\Controllers\Api\V1\SubmissionController;
use App\Http\Controllers\Api\V1\VerificationController;
use App\Http\Controllers\Api\V1\VillageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Documentation (self-hosted, no third-party CDN — SRS NF-07)
|--------------------------------------------------------------------------
*/

Route::get('docs', [DocsController::class, 'page'])->name('api.docs');
Route::get('openapi.json', [DocsController::class, 'spec'])->name('api.openapi');

/*
|--------------------------------------------------------------------------
| Version 1
|--------------------------------------------------------------------------
|
| Two audiences (SRS §6.4): anonymous public reads of village data, and the
| authenticated citizen's own request flow. Staff work through the web
| dashboard and have no endpoints here. Every group carries a rate limiter.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    /*
     * Public reads — no authentication.
     */
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/{letterType:slug}', [ServiceController::class, 'show'])->name('services.show');

        Route::get('content/{type}', [ContentController::class, 'index'])->name('content.index');
        Route::get('content/{type}/{content:slug}', [ContentController::class, 'show'])->name('content.show');

        Route::get('statistics', [StatisticController::class, 'index'])->name('statistics.index');
        Route::get('officials', [OfficialController::class, 'index'])->name('officials.index');
        Route::get('village', [VillageController::class, 'show'])->name('village.show');

        // Credential exchange is throttled harder than ordinary reads.
        Route::post('auth/token', [AuthController::class, 'token'])
            ->middleware('throttle:api-token')
            ->name('auth.token');
    });

    /*
     * Public letter verification — unauthenticated but takes an unguessable
     * token, so it gets its own limiter (SRS F-04.13).
     */
    Route::get('verify/{token}', [VerificationController::class, 'show'])
        ->middleware('throttle:api-verify')
        ->name('verify.show');

    /*
     * Authenticated citizen — Sanctum bearer token.
     */
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::delete('auth/token', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::post('submissions/{letterType:slug}', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::patch('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
        Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
        Route::post('submissions/{submission}/submit', [SubmissionController::class, 'submit'])->name('submissions.submit');
        Route::post('submissions/{submission}/cancel', [SubmissionController::class, 'cancel'])->name('submissions.cancel');

        Route::post('submissions/{submission}/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    });
});
