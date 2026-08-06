<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * sign-in name for staff and officials.
 *
 * citizens sign in with their nik, which is the identifier they already carry
 * on their ktp. staff and officials are not addressed as residents when they
 * work — and an office holder is not necessarily registered in this village at
 * all — so they get a short username instead.
 *
 * nullable because only staff accounts have one, and unique because it is an
 * authentication identifier: two accounts answering to the same username would
 * make a sign-in ambiguous. mysql allows many nulls under a unique index, so
 * every citizen row can leave it empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 32)->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
