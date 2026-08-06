<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * requests, attachments, the status trail and issued letters
 * (srs §5.1 — submissions, attachments, status_histories, issued_documents, number_sequences).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_no', 30)->unique();
            $table->foreignId('applicant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('letter_type_id')->constrained('letter_types')->restrictOnDelete();

            $table->json('form_data');
            $table->text('purpose');

            $table->string('status', 30)->default('draft')->index();
            $table->string('channel', 20)->default('online');

            // set when an operator files on behalf of a walk-in citizen (br-12).
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verifier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validator_id')->nullable()->constrained('users')->nullOnDelete();

            // signing office this request is routed to, snapshotted from the
            // letter type when a verifier forwards it (App\Enums\OfficialPosition).
            // only an official holding this office sees it in their queue and may sign.
            $table->string('assigned_position', 30)->nullable()->index();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('operator_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
            $table->index(['applicant_id', 'status']);
        });

        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained('document_requirements')->nullOnDelete();
            $table->string('original_name');

            // stored on a private disk; never served by a public url.
            $table->string('path');
            $table->string('disk', 30)->default('local');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->string('file_hash', 64)->nullable();

            $table->string('verification_status', 30)->default('pending');
            $table->string('note')->nullable();
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // the timeline shows the role, never the officer's personal name.
            $table->string('actor_role', 30)->nullable();
            $table->string('actor_position', 120)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['submission_id', 'created_at']);
        });

        Schema::create('issued_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained('submissions')->cascadeOnDelete();
            $table->string('letter_no', 80)->unique();
            $table->string('classification_code', 20);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');

            // snapshot of the rendered letter: an issued letter never changes (br-10).
            $table->text('letter_body');
            $table->string('document_hash', 64);
            $table->string('qr_token', 64)->unique();

            $table->foreignId('signer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signer_name');
            $table->string('signer_position', 120);
            $table->date('issued_date');
            $table->date('valid_until')->nullable();

            $table->string('validity_status', 20)->default('valid');
            $table->string('revocation_reason')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['year', 'classification_code']);
        });

        // sequence counter per year and classification code. rows are locked for
        // update while a number is drawn, so a number can never be issued twice
        // (srs br-08, nf-16).
        Schema::create('number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('classification_code', 20);
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['year', 'classification_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('issued_documents');
        Schema::dropIfExists('status_histories');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('submissions');
    }
};
