<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The SEO fields: seo_metadata and seo_metadata_translations, with the schema of
 * twill-metadata (cwsdigital/twill-metadata) plus the page type.
 *
 * A project coming from twill-metadata keeps its data: its metadata and
 * metadata_translations tables are renamed, not copied. twill-metadata reads
 * the old names, so it goes away in the same deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_metadata') && Schema::hasTable('metadata') && Schema::hasTable('metadata_translations')) {
            Schema::rename('metadata', 'seo_metadata');
            Schema::rename('metadata_translations', 'seo_metadata_translations');
        }

        if (! Schema::hasTable('seo_metadata')) {
            Schema::create('seo_metadata', function (Blueprint $table) {
                $table->id();
                $table->string('og_type')->nullable();
                // Unused: the social image is the og_image media of the described model.
                // Kept for compatibility with twill-metadata.
                $table->string('og_image')->nullable();
                $table->string('card_type')->nullable();
                $table->boolean('noindex')->default(false);
                $table->boolean('nofollow')->default(false);
                $table->unsignedBigInteger('meta_describable_id');
                $table->string('meta_describable_type');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['meta_describable_id', 'meta_describable_type']);
            });
        }

        if (! Schema::hasTable('seo_metadata_translations')) {
            Schema::create('seo_metadata_translations', function (Blueprint $table) {
                // metadata_id, as in twill-metadata: the key of the Metadata model.
                createDefaultTranslationsTableFields($table, 'metadata', 'seo_metadata');

                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('og_title')->nullable();
                $table->text('og_description')->nullable();
                $table->string('canonical_url')->nullable();
            });
        }

        // The page type a record picks among its model's $structuredDataTypes.
        if (! Schema::hasColumn('seo_metadata', 'schema_type')) {
            Schema::table('seo_metadata', function (Blueprint $table) {
                $table->string('schema_type')->nullable();
            });
        }
    }

    /** Gives the tables back their twill-metadata names, with their data. */
    public function down(): void
    {
        if (Schema::hasTable('seo_metadata') && ! Schema::hasTable('metadata')) {
            Schema::rename('seo_metadata', 'metadata');
        }

        if (Schema::hasTable('seo_metadata_translations') && ! Schema::hasTable('metadata_translations')) {
            Schema::rename('seo_metadata_translations', 'metadata_translations');
        }
    }
};
