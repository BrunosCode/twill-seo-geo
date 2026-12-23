<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The title and description of each URL, as the page shows them, kept at
 * each sync: the checks of duplicates read them without loading the records.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sitemap_items', 'title')) {
            Schema::table('sitemap_items', function (Blueprint $table) {
                $table->string('title', 512)->nullable();
                $table->text('description')->nullable();
                $table->index(['locale', 'title']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sitemap_items', 'title')) {
            Schema::table('sitemap_items', function (Blueprint $table) {
                $table->dropIndex(['locale', 'title']);
                $table->dropColumn(['title', 'description']);
            });
        }
    }
};
