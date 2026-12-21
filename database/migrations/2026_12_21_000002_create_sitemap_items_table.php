<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_items', function (Blueprint $table) {
            // published: the URL is in the sitemap; editors can leave it out.
            createDefaultTableFields($table);
            $table->morphs('sitemapable');
            $table->string('locale', 12);
            $table->string('url', 2048);
            $table->timestamp('last_modified_at')->nullable();

            $table->unique(['sitemapable_type', 'sitemapable_id', 'locale']);
            $table->index(['locale', 'published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_items');
    }
};
