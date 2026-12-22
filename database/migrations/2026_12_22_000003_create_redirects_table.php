<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The redirects table many Twill projects already have (source, destination, status,
 * auto_prepend_locale): created when missing, completed when it exists, so
 * the redirects already there keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('redirects')) {
            Schema::create('redirects', function (Blueprint $table) {
                createDefaultTableFields($table);
                $table->string('source', 255)->index();
                $table->string('destination', 2048);
                $table->integer('status')->default(301);
                $table->boolean('auto_prepend_locale')->default(false);
                $table->nullableMorphs('redirectable');
            });

            return;
        }

        Schema::table('redirects', function (Blueprint $table) {
            if (! Schema::hasColumn('redirects', 'status')) {
                $table->integer('status')->default(301);
            }

            if (! Schema::hasColumn('redirects', 'auto_prepend_locale')) {
                $table->boolean('auto_prepend_locale')->default(false);
            }

            if (! Schema::hasColumn('redirects', 'redirectable_type')) {
                $table->nullableMorphs('redirectable');
            }
        });
    }

    public function down(): void
    {
        // The table may predate the package: only the package columns go.
        if (Schema::hasColumn('redirects', 'redirectable_type')) {
            Schema::table('redirects', function (Blueprint $table) {
                $table->dropMorphs('redirectable');
            });
        }
    }
};
