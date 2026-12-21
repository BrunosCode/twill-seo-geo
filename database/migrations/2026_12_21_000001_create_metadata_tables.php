<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The schema twill-metadata (cwsdigital/twill-metadata) ends up with after its
 * own migrations, so a project can switch package without moving data.
 * Projects that already ran twill-metadata's migrations skip both tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('metadata')) {
            Schema::create('metadata', function (Blueprint $table) {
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

        if (! Schema::hasTable('metadata_translations')) {
            Schema::create('metadata_translations', function (Blueprint $table) {
                createDefaultTranslationsTableFields($table, 'metadata');

                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('og_title')->nullable();
                $table->text('og_description')->nullable();
                $table->string('canonical_url')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Left empty on purpose: the tables may hold the data of twill-metadata,
        // which this migration did not create.
    }
};
