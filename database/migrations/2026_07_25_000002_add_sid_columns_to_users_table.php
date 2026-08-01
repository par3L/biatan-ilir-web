<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account fields for citizen registration and role assignment
 * (SRS F-03.1, F-03.3, F-03.6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('citizen')->index();
            $table->string('account_status', 30)->default('pending_verification')->index();

            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('phone', 20)->nullable();

            // Set once an operator has matched the registrant to the register.
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('id_card_path')->nullable();

            // Printed under the signature on issued letters.
            $table->string('position', 120)->nullable();

            // For the `official` role only: which signing office this user holds
            // (see App\Enums\OfficialPosition). Letters routed to that office may
            // be signed by this user.
            $table->string('official_position', 30)->nullable()->index();

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['resident_id']);
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'role', 'account_status', 'nik', 'nik_hash', 'phone', 'resident_id',
                'id_card_path', 'position', 'official_position', 'verified_by', 'verified_at', 'rejection_reason',
            ]);
        });
    }
};
