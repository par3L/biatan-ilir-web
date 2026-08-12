<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * drop the family relationship column.
 *
 * the column existed to record who heads a household — "Kepala Keluarga",
 * "Istri", "Anak". the office cannot establish that reliably: nothing in the
 * data says which member of a family card is its head, and an operator filling
 * it in by hand is guessing at the same question. a field that is guessed at is
 * worse than no field, because it is stated on screen as if it were known.
 *
 * no letter template ever used it, and the counter labelled "Kepala keluarga"
 * on the register was in fact counting family cards, so nothing that mattered
 * depended on it. the remaining household view still lists who lives on a
 * family card and how old they are, which is what an operator and a ketua rt
 * actually work from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->dropColumn('family_relationship');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->string('family_relationship', 40)->nullable()->after('marital_status');
        });
    }
};
