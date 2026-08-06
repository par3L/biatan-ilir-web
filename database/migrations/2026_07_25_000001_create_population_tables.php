<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * population register (srs §5.1 — families, residents).
 *
 * `nik` and `family_card_no` are confidential under uu pdp, so they are stored
 * encrypted. a blind index (`*_hash`) carries the uniqueness constraint and
 * makes exact-match lookup possible without decrypting every row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table): void {
            $table->id();
            $table->text('family_card_no');
            $table->string('family_card_no_hash', 64)->unique();
            $table->string('address');
            $table->string('hamlet', 60);
            $table->string('rt', 10)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('hamlet');
        });

        Schema::create('residents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();

            $table->text('nik');
            $table->string('nik_hash', 64)->unique();
            $table->string('name');
            $table->string('birth_place', 80)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 1)->nullable()->comment('L atau P');
            $table->string('religion', 30)->nullable();
            $table->string('education', 40)->nullable();
            $table->string('occupation', 60)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('family_relationship', 40)->nullable();
            $table->string('nationality', 20)->default('WNI');
            $table->string('address')->nullable();
            $table->string('hamlet', 60)->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('residency_status', 30)->default('tetap');
            $table->date('died_at')->nullable();
            $table->date('moved_at')->nullable();
            $table->timestamps();

            // deletions are soft and must carry a reason (srs br-06).
            $table->softDeletes();
            $table->string('deletion_reason')->nullable();

            $table->index('name');
            $table->index('hamlet');
            $table->index('residency_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('residents');
        Schema::dropIfExists('families');
    }
};
