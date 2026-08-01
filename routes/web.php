<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterVerificationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicMessageController;
use App\Http\Controllers\PublicServiceController;
use App\Http\Controllers\Publikasi\ContentController;
use App\Http\Controllers\Publikasi\VillageProfileController;
use App\Http\Controllers\Rt\RtResidentController;
use App\Http\Controllers\Staff\ArchiveController;
use App\Http\Controllers\Staff\DocumentVerificationController;
use App\Http\Controllers\Staff\QueueController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\ResidentAccountController;
use App\Http\Controllers\Staff\ResidentController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\ValidationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public portal — no login
|--------------------------------------------------------------------------
*/

Route::get('/', [PortalController::class, 'home'])->name('home');
Route::get('/profile', [PortalController::class, 'profile'])->name('profile');
Route::get('/location', [PortalController::class, 'location'])->name('location');
Route::get('/structure', [PortalController::class, 'structure'])->name('structure');

Route::get('/products', [PortalController::class, 'products'])->name('products.index');
Route::get('/products/{content:slug}', [PortalController::class, 'productDetail'])->name('products.show');
Route::get('/tourism', [PortalController::class, 'tourism'])->name('tourism.index');
Route::get('/tourism/{content:slug}', [PortalController::class, 'tourismDetail'])->name('tourism.show');
Route::get('/news', [PortalController::class, 'news'])->name('news.index');
Route::get('/news/{content:slug}', [PortalController::class, 'newsDetail'])->name('news.show');

Route::get('/services', [PublicServiceController::class, 'index'])->name('services.index');
Route::get('/services/{letterType:slug}', [PublicServiceController::class, 'show'])->name('services.show');

// Public letter verification (SRS F-04.13). Rate limited because the endpoint
// is unauthenticated and takes a token.
Route::get('/verify', [LetterVerificationController::class, 'index'])->name('verify.index');
Route::get('/verify/{token}', [LetterVerificationController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('verify.show');

Route::post('/messages', [PublicMessageController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('messages.store');

/*
|--------------------------------------------------------------------------
| Citizen area — requires login
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('submissions/new/{letterType:slug}', [SubmissionController::class, 'create'])->name('submissions.create');
    Route::post('submissions/{letterType:slug}', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('submissions/{submission}/edit', [SubmissionController::class, 'edit'])->name('submissions.edit');
    Route::patch('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
    Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
    Route::post('submissions/{submission}/submit', [SubmissionController::class, 'submit'])->name('submissions.submit');
    Route::post('submissions/{submission}/cancel', [SubmissionController::class, 'cancel'])->name('submissions.cancel');

    Route::post('submissions/{submission}/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('submissions/{submission}/letter', [LetterController::class, 'show'])->name('letter.show');

    /*
     * Ketua RT — a citizen additionally trusted to view the residents of their
     * own RT (SRS §3.1 — RT scope). Read-only; every record is scoped to the
     * RT's own hamlet and RT number in the controller.
     */
    Route::middleware('role:rt')->prefix('rt')->name('rt.')->group(function (): void {
        Route::get('residents', [RtResidentController::class, 'index'])->name('residents.index');
        Route::get('residents/{resident}', [RtResidentController::class, 'show'])->name('residents.show');
    });
});

/*
|--------------------------------------------------------------------------
| Publikasi — public content & front-page copy
|--------------------------------------------------------------------------
|
| Staff Publikasi (and the super administrator) maintain the news, products,
| tourism entries and the editable village profile shown on the public portal
| (SRS F-01.7). They cannot touch submissions or the population register.
|
*/

Route::middleware(['auth', 'verified', 'role:publikasi,super_admin'])
    ->prefix('publikasi')
    ->name('publikasi.')
    ->group(function (): void {
        // Bound by id, not slug: a CMS edits by stable key, and the slug may be
        // changed on the very form these routes serve.
        Route::get('content', [ContentController::class, 'index'])->name('content.index');
        Route::get('content/new', [ContentController::class, 'create'])->name('content.create');
        Route::post('content', [ContentController::class, 'store'])->name('content.store');
        Route::get('content/{content:id}/edit', [ContentController::class, 'edit'])->name('content.edit');
        Route::post('content/{content:id}', [ContentController::class, 'update'])->name('content.update');
        Route::post('content/{content:id}/publish', [ContentController::class, 'togglePublish'])->name('content.publish');
        Route::delete('content/{content:id}', [ContentController::class, 'destroy'])->name('content.destroy');

        Route::get('profile', [VillageProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [VillageProfileController::class, 'update'])->name('profile.update');
    });

/*
|--------------------------------------------------------------------------
| Staff area — operators & validators
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:verification,official,super_admin'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function (): void {
        Route::get('queue', [QueueController::class, 'index'])->name('queue');
        Route::get('queue/{submission}', [QueueController::class, 'show'])->name('queue.show');

        Route::post('queue/{submission}/start', [DocumentVerificationController::class, 'start'])->name('start');
        Route::post('queue/{submission}/revision', [DocumentVerificationController::class, 'requestRevision'])->name('revision');
        Route::post('queue/{submission}/forward', [DocumentVerificationController::class, 'forward'])->name('forward');
        Route::post('queue/{submission}/reject', [DocumentVerificationController::class, 'reject'])->name('reject');
        Route::post('queue/{submission}/archive', [DocumentVerificationController::class, 'archive'])->name('archive');

        Route::get('residents', [ResidentController::class, 'index'])->name('residents.index');
        Route::get('residents/new', [ResidentController::class, 'create'])->name('residents.create');
        Route::post('residents', [ResidentController::class, 'store'])->name('residents.store');
        Route::get('residents/{resident}', [ResidentController::class, 'show'])->name('residents.show');
        Route::get('residents/{resident}/edit', [ResidentController::class, 'edit'])->name('residents.edit');
        Route::patch('residents/{resident}', [ResidentController::class, 'update'])->name('residents.update');
        Route::delete('residents/{resident}', [ResidentController::class, 'destroy'])->name('residents.destroy');
        Route::post('residents/export', [ResidentController::class, 'export'])->name('residents.export');

        Route::get('accounts', [ResidentAccountController::class, 'index'])->name('accounts.index');
        Route::post('accounts/{user}/verify', [ResidentAccountController::class, 'verify'])->name('accounts.verify');
        Route::post('accounts/{user}/reject', [ResidentAccountController::class, 'reject'])->name('accounts.reject');

        // Appoint or dismiss a Ketua RT (SRS §3.1). Any of these staff may do
        // it; the policy check inside enforces canAssignRt().
        Route::post('accounts/{user}/rt-role', [ResidentAccountController::class, 'toggleRtRole'])->name('accounts.rt-role');

        Route::get('archive', [ArchiveController::class, 'index'])->name('archive.index');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

/*
|--------------------------------------------------------------------------
| Validation — signing officer only
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:official'])
    ->prefix('validation')
    ->name('validation.')
    ->group(function (): void {
        Route::get('/', [ValidationController::class, 'index'])->name('index');
        Route::get('{submission}', [ValidationController::class, 'show'])->name('show');
        Route::post('{submission}/approve', [ValidationController::class, 'approve'])->name('approve');
        Route::post('{submission}/send-back', [ValidationController::class, 'sendBack'])->name('send-back');
        Route::post('{submission}/reject', [ValidationController::class, 'reject'])->name('reject');
    });

/*
|--------------------------------------------------------------------------
| System administration
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    // A signing official may also read the trail (SRS §3.1).
    Route::get('audit', AuditController::class)
        ->middleware('role:super_admin,official')
        ->name('audit');
});

require __DIR__.'/settings.php';
