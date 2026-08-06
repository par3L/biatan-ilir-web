<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * service catalogue (srs §5.1 — letter_types, form_fields, document_requirements).
 *
 * a new letter type is added by inserting rows here: its form fields, its
 * required attachments and its body template are all data, so no redeploy is
 * needed (srs f-04.2, nf-21).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description');
            $table->text('legal_basis')->nullable();
            $table->string('classification_code', 20)->comment('Kode klasifikasi arsip, mis. 470');
            $table->unsignedSmallInteger('estimated_days')->default(1);
            $table->unsignedInteger('fee')->default(0)->comment('0 berarti Gratis');
            $table->string('responsible_unit')->nullable();

            // which signing office this letter is routed to (App\Enums\OfficialPosition).
            // verification staff forward here; only officials of this office sign.
            $table->string('signer_position', 30)->default('kepala_desa');

            $table->string('icon', 40)->default('file-text');

            // body of the letter. `{placeholder}` tokens are replaced with form
            // answers and applicant data when the letter is issued.
            $table->text('body_template');

            $table->boolean('active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('form_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('label');
            $table->string('type', 20)->default('text')->comment('text|textarea|date|number|tel|select');
            $table->boolean('required')->default(true);
            $table->string('validation_rules')->nullable()->comment('Aturan validasi Laravel tambahan');
            $table->json('options')->nullable()->comment('Pilihan untuk tipe select');
            $table->string('hint')->nullable();
            $table->string('prefill', 40)->nullable()->comment('Atribut warga untuk prapengisian');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['letter_type_id', 'key']);
        });

        Schema::create('document_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->string('name');
            $table->string('note')->nullable();
            $table->boolean('required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requirements');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('letter_types');
    }
};
