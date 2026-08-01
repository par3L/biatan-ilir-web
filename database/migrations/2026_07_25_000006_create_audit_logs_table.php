<?php

declare(strict_types=1);

use App\Models\AuditLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit trail (SRS NF-18).
 *
 * Every CRUD action on personal data, every status change and every export is
 * recorded with actor, time, IP and before/after values. Rows are never updated
 * or deleted by application code — {@see AuditLog} enforces this.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // Kept denormalised so the trail survives account deletion.
            $table->string('actor_name')->nullable();
            $table->string('actor_role', 30)->nullable();

            $table->string('action', 60)->index();
            $table->string('entity', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['entity', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
