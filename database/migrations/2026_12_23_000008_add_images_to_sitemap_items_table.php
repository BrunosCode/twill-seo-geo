<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The images of each URL, kept at each sync for the image sitemap. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sitemap_items', 'images')) {
            Schema::table('sitemap_items', function (Blueprint $table) {
                $table->json('images')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sitemap_items', 'images')) {
            Schema::table('sitemap_items', function (Blueprint $table) {
                $table->dropColumn('images');
            });
        }
    }
};
