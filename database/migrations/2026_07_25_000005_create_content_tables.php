<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public portal content (SRS §5.1 — contents, village_officials, statistics,
 * settings and the public message inbox).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20)->index()->comment('news|product|tourism');
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('summary', 400);
            $table->longText('body');
            $table->string('image')->nullable();
            $table->json('gallery')->nullable();

            // Type-specific fields: pelaku usaha and kontak for a product,
            // koordinat, fasilitas and jam operasional for a destination.
            $table->json('meta')->nullable();

            $table->string('category', 60)->nullable()->index();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('village_officials', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('position', 120);
            $table->foreignId('supervisor_id')->nullable()->constrained('village_officials')->nullOnDelete();
            $table->string('photo')->nullable();
            $table->text('main_duties')->nullable();
            $table->string('term', 40)->nullable();

            // Official service contact only — never a personal number (BR-03).
            $table->string('office_contact', 60)->nullable();
            $table->string('office_email')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Every published statistic carries its source and last-updated date —
        // no number ships without them (design system §4, SRS BR-02).
        Schema::create('village_statistics', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->string('value', 40);
            $table->string('unit', 30)->nullable();
            $table->string('delta', 40)->nullable();
            $table->string('source');
            $table->date('updated_on');
            $table->string('category', 40)->default('umum')->index();
            $table->boolean('public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key', 60)->primary();
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('public_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('ticket_no', 30)->unique();
            $table->string('status', 20)->default('new')->index();
            $table->text('reply')->nullable();
            $table->foreignId('replied_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_messages');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('village_statistics');
        Schema::dropIfExists('village_officials');
        Schema::dropIfExists('contents');
    }
};
