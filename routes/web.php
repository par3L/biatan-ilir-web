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
use App\Http\Controllers\Publikasi\HomePageController;
use App\Http\Controllers\Publikasi\LetterTypeController;
use App\Http\Controllers\Publikasi\VillageOfficialController;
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

// public portal, reachable without logging in.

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

// public letter verification (srs f-04.13). rate limited because the endpoint
// is unauthenticated and takes a token.
Route::get('/verify', [LetterVerificationController::class, 'index'])->name('verify.index');
Route::get('/verify/{token}', [LetterVerificationController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('verify.show');

Route::post('/messages', [PublicMessageController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('messages.store');

// citizen area. everything here needs a verified account.

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    /*
     * the letter catalogue inside the dashboard. registered before the
     * `new/{letterType}` route it shares a prefix with — different segment
     * counts, so they cannot collide, but keeping the bare path first states
     * the intent: "new" on its own is the picker, "new/x" is the form for x.
     */
    Route::get('submissions/new', [SubmissionController::class, 'choose'])->name('submissions.choose');
    Route::get('submissions/new/{letterType:slug}', [SubmissionController::class, 'create'])->name('submissions.create');

    /*
     * creating a draft and sending it are the two writes a citizen can repeat
     * freely, and each one lands in the office's queue and on disk. the limits
     * are far above what filling in a form by hand can reach, and only stop a
     * script from flooding the queue faster than staff can clear it.
     */
    Route::post('submissions/{letterType:slug}', [SubmissionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('submissions.store');
    Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('submissions/{submission}/edit', [SubmissionController::class, 'edit'])->name('submissions.edit');
    Route::patch('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
    Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
    Route::post('submissions/{submission}/submit', [SubmissionController::class, 'submit'])
        ->middleware('throttle:10,1')
        ->name('submissions.submit');
    Route::post('submissions/{submission}/cancel', [SubmissionController::class, 'cancel'])->name('submissions.cancel');

    // each upload writes up to 5 mb to the private disk.
    Route::post('submissions/{submission}/attachments', [AttachmentController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // what the applicant will get, shown before an official signs it.
    Route::get('submissions/{submission}/preview', [LetterController::class, 'preview'])->name('letter.preview');
    Route::get('submissions/{submission}/letter', [LetterController::class, 'show'])->name('letter.show');

    /*
     * ketua rt — a citizen additionally trusted to view the residents of their
     * own rt (srs §3.1 — rt scope). read-only; every record is scoped to the
     * rt's own rt number in the controller.
     */
    Route::middleware('role:rt')->prefix('rt')->name('rt.')->group(function (): void {
        Route::get('residents', [RtResidentController::class, 'index'])->name('residents.index');
        Route::get('residents/{resident}', [RtResidentController::class, 'show'])->name('residents.show');
    });
});

/*
 * publikasi: public content and front-page copy.
 *
 * staff publikasi (and the super administrator) maintain the news, products,
 * tourism entries and the editable village profile shown on the public portal
 * (srs f-01.7). they cannot touch submissions or the population register.
 */

Route::middleware(['auth', 'verified', 'role:publikasi,super_admin'])
    ->prefix('publikasi')
    ->name('publikasi.')
    ->group(function (): void {
        // bound by id, not slug: a cms edits by stable key, and the slug may be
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

        /*
         * the leadership structure behind /structure. posted rather than
         * patched because each save may carry a photo upload, and php only
         * parses multipart bodies on post.
         */
        Route::get('officials', [VillageOfficialController::class, 'index'])->name('officials.index');
        Route::post('officials', [VillageOfficialController::class, 'store'])->name('officials.store');
        Route::post('officials/order', [VillageOfficialController::class, 'reorder'])->name('officials.reorder');
        Route::post('officials/{official}', [VillageOfficialController::class, 'update'])->name('officials.update');
        Route::post('officials/{official}/toggle', [VillageOfficialController::class, 'toggle'])->name('officials.toggle');
        Route::delete('officials/{official}', [VillageOfficialController::class, 'destroy'])->name('officials.destroy');

        // the landing page: hero copy, hero image and the section intros.
        // posted rather than patched because it carries a file upload.
        Route::get('home', [HomePageController::class, 'edit'])->name('home.edit');
        Route::post('home', [HomePageController::class, 'update'])->name('home.update');

        // the letter-service catalogue behind /services. bound by id for the
        // same reason as content: the slug is editable on this very form.
        Route::get('letter-types', [LetterTypeController::class, 'index'])->name('letter-types.index');
        Route::get('letter-types/new', [LetterTypeController::class, 'create'])->name('letter-types.create');
        Route::post('letter-types', [LetterTypeController::class, 'store'])->name('letter-types.store');
        Route::get('letter-types/{letterType:id}/edit', [LetterTypeController::class, 'edit'])->name('letter-types.edit');
        Route::patch('letter-types/{letterType:id}', [LetterTypeController::class, 'update'])->name('letter-types.update');
        Route::post('letter-types/{letterType:id}/toggle', [LetterTypeController::class, 'toggle'])->name('letter-types.toggle');
        Route::delete('letter-types/{letterType:id}', [LetterTypeController::class, 'destroy'])->name('letter-types.destroy');
    });

// staff area: verification staff, signing officials and the super administrator.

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
        /*
         * bulk register maintenance. both sides speak the same spreadsheet
         * shape, so an export can be corrected offline and imported back — see
         * App\Support\ResidentSheet for the column contract.
         */
        Route::get('residents/import/template', [ResidentController::class, 'template'])->name('residents.template');
        // throttled: parsing a spreadsheet is the most expensive thing an
        // operator can ask of this app, and a bulk export releases unmasked
        // personal data. neither is an action anybody repeats in a burst.
        Route::post('residents/import', [ResidentController::class, 'import'])
            ->middleware('throttle:6,1')
            ->name('residents.import');
        Route::post('residents', [ResidentController::class, 'store'])->name('residents.store');
        Route::get('residents/{resident}', [ResidentController::class, 'show'])->name('residents.show');
        Route::get('residents/{resident}/edit', [ResidentController::class, 'edit'])->name('residents.edit');
        Route::patch('residents/{resident}', [ResidentController::class, 'update'])->name('residents.update');
        Route::delete('residents/{resident}', [ResidentController::class, 'destroy'])->name('residents.destroy');
        Route::post('residents/export', [ResidentController::class, 'export'])
            ->middleware('throttle:6,1')
            ->name('residents.export');

        Route::get('accounts', [ResidentAccountController::class, 'index'])->name('accounts.index');
        Route::post('accounts/{user}/verify', [ResidentAccountController::class, 'verify'])->name('accounts.verify');
        Route::post('accounts/{user}/reject', [ResidentAccountController::class, 'reject'])->name('accounts.reject');

        // appoint or dismiss a ketua rt (srs §3.1). any of these staff may do
        // it; the policy check inside enforces canAssignRt().
        Route::post('accounts/{user}/rt-role', [ResidentAccountController::class, 'toggleRtRole'])->name('accounts.rt-role');

        Route::get('archive', [ArchiveController::class, 'index'])->name('archive.index');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

// validation desk. only a signing official may reach it.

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

// system administration.

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('users', [UserController::class, 'index'])->name('users.index');

        // changing a role or account status is privilege escalation, so the
        // administrator must re-enter their password first. this limits the
        // damage of an unattended session or a stolen cookie (owasp asvs 4.0
        // §2.2 — re-authentication before sensitive operations).
        Route::patch('users/{user}', [UserController::class, 'update'])
            ->middleware('password.confirm')
            ->name('users.update');

        // handing out a new sign-in name or password is at least as sensitive
        // as a role change — it grants someone access under an existing
        // identity — so it sits behind the same re-authentication gate.
        Route::patch('users/{user}/credentials', [UserController::class, 'credentials'])
            ->middleware('password.confirm')
            ->name('users.credentials');
    });

    // a signing official may also read the trail (srs §3.1).
    Route::get('audit', AuditController::class)
        ->middleware('role:super_admin,official')
        ->name('audit');
});

require __DIR__.'/settings.php';
