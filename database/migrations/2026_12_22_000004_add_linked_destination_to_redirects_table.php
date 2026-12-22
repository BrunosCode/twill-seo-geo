<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A redirect may lead to a record instead of a fixed path: then
 * redirectable_type / redirectable_id name the record, locale the language
 * of its URL, and destination is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('redirects', function (Blueprint $table) {
            if (! Schema::hasColumn('redirects', 'locale')) {
                $table->string('locale', 12)->nullable();
            }

            $table->string('destination', 2048)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('redirects', 'locale')) {
            Schema::table('redirects', function (Blueprint $table) {
                $table->dropColumn('locale');
            });
        }
    }
};
