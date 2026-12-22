<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('not_found_urls', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('path', 255)->unique();
            $table->unsignedInteger('hits')->default(0)->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_referer', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_urls');
    }
};
