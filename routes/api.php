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

// self-hosted api documentation. no third-party cdn is used (srs nf-07).

// public and rebuilt per request, so they are throttled like any other read.
Route::middleware('throttle:api')->group(function (): void {
    Route::get('docs', [DocsController::class, 'page'])->name('api.docs');
    Route::get('openapi.json', [DocsController::class, 'spec'])->name('api.openapi');
});

/*
 * version 1 of the json api.
 *
 * two audiences (srs §6.4): anonymous public reads of village data, and the
 * authenticated citizen's own request flow. staff work through the web
 * dashboard and have no endpoints here. every group carries a rate limiter.
 */

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    /*
     * public reads — no authentication.
     */
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/{letterType:slug}', [ServiceController::class, 'show'])->name('services.show');

        Route::get('content/{type}', [ContentController::class, 'index'])->name('content.index');
        Route::get('content/{type}/{content:slug}', [ContentController::class, 'show'])->name('content.show');

        Route::get('statistics', [StatisticController::class, 'index'])->name('statistics.index');
        Route::get('officials', [OfficialController::class, 'index'])->name('officials.index');
        Route::get('village', [VillageController::class, 'show'])->name('village.show');

        // credential exchange is throttled harder than ordinary reads.
        Route::post('auth/token', [AuthController::class, 'token'])
            ->middleware('throttle:api-token')
            ->name('auth.token');
    });

    /*
     * public letter verification — unauthenticated but takes an unguessable
     * token, so it gets its own limiter (srs f-04.13).
     */
    Route::get('verify/{token}', [VerificationController::class, 'show'])
        ->middleware('throttle:api-verify')
        ->name('verify.show');

    /*
     * authenticated citizen — sanctum bearer token.
     *
     * `account.active` sits alongside `auth:sanctum` on purpose: a token proves
     * only that it was issued, so without it a credential minted before the
     * office deactivated an account would keep working (srs f-03.3, br-05).
     */
    Route::middleware(['auth:sanctum', 'account.active', 'throttle:api'])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::delete('auth/token', [AuthController::class, 'logout'])->name('auth.logout');

        /*
         * submissions. a request is created against the collection with the
         * service named in the body — the rest convention — so `{submission}`
         * always means a ticket number and never doubles as a letter-type slug.
         */
        Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::post('submissions', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::patch('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
        Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');

        // workflow transitions. these are deliberately named sub-resources
        // rather than a patch on `status`: each is a distinct, audited act with
        // its own authorisation, not a free-form field update.
        Route::post('submissions/{submission}/submit', [SubmissionController::class, 'submit'])->name('submissions.submit');
        Route::post('submissions/{submission}/cancel', [SubmissionController::class, 'cancel'])->name('submissions.cancel');

        // attachments are a sub-collection of a submission; the binary itself is
        // addressed directly because a file id is unique on its own.
        Route::post('submissions/{submission}/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    });
});
