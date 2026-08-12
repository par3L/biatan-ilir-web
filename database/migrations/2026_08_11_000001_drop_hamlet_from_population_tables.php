<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * drop the hamlet column from the population tables.
 *
 * kampung biatan ilir has no dusun. it is divided into five rukun tetangga and
 * nothing above them, so an area was only ever identified by its rt number and
 * the hamlet column held a value that does not describe anything real. it was
 * also load-bearing in the wrong place: a ketua rt's scope was matched on
 * hamlet *and* rt, which is one condition more than the village actually has.
 *
 * the column is dropped rather than left unused so nothing can quietly start
 * depending on it again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            // the index has to go first: mysql will not drop a column an index
            // still covers.
            $table->dropIndex(['hamlet']);
            $table->dropColumn('hamlet');
        });

        Schema::table('families', function (Blueprint $table): void {
            $table->dropIndex(['hamlet']);
            $table->dropColumn('hamlet');
        });

        // rt carries the scoping on its own now, so it is worth an index.
        Schema::table('residents', function (Blueprint $table): void {
            $table->index('rt');
        });

        Schema::table('families', function (Blueprint $table): void {
            $table->index('rt');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table): void {
            $table->dropIndex(['rt']);
            $table->string('hamlet', 60)->nullable();
            $table->index('hamlet');
        });

        Schema::table('families', function (Blueprint $table): void {
            $table->dropIndex(['rt']);
            $table->string('hamlet', 60)->nullable();
            $table->index('hamlet');
        });
    }
};
