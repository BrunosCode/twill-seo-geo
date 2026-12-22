<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The demo modules of the structured data types: posts, products, events, FAQs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->timestamp('publish_start_date')->nullable();
        });

        Schema::create('products', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->string('sku')->nullable();
            $table->string('brand')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('availability')->nullable();
        });

        Schema::create('events', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('venue')->nullable();
            $table->string('street')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('online_url')->nullable();
        });

        Schema::create('faqs', function (Blueprint $table) {
            createDefaultTableFields($table);
            $table->json('questions')->nullable();
        });

        foreach (['post', 'product', 'event', 'faq'] as $module) {
            Schema::create("{$module}_translations", function (Blueprint $table) use ($module) {
                createDefaultTranslationsTableFields($table, $module);
                $table->string('title')->nullable();

                if ($module !== 'faq') {
                    $table->text('description')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['post', 'product', 'event', 'faq'] as $module) {
            Schema::dropIfExists("{$module}_translations");
            Schema::dropIfExists("{$module}s");
        }
    }
};
