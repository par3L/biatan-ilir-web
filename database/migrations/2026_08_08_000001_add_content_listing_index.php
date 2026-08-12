<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * a composite index for the public content listings.
 *
 * every public content page runs the same shape of query: filter by `type` and
 * a published `status`, then order by `published_at` descending. `type` and
 * `status` already have their own single-column indexes, but the database still
 * has to sort the matched rows by date. one composite index in exactly that
 * order lets it filter and return already-sorted rows, which keeps the news,
 * product and tourism lists fast as the content table grows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->index(['type', 'status', 'published_at'], 'contents_listing_index');
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->dropIndex('contents_listing_index');
        });
    }
};
