<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The page type a record picks among its model's $structuredDataTypes. One
 * nullable column more on twill-metadata's table, which ignores it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('metadata') && ! Schema::hasColumn('metadata', 'schema_type')) {
            Schema::table('metadata', function (Blueprint $table) {
                $table->string('schema_type')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('metadata', 'schema_type')) {
            Schema::table('metadata', function (Blueprint $table) {
                $table->dropColumn('schema_type');
            });
        }
    }
};
