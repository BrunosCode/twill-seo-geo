<?php

use BrunosCode\TwillSeoGeo\Tests\TestCase;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class)->in(__DIR__);

/** Twill's tables and the package's, as in an app: syncing a record reads its SEO image. */
function migrateSeoGeo(): void
{
    test()->artisan('migrate')->assertSuccessful();
}

function createArticlesTables(): void
{
    Schema::create('articles', function ($table) {
        $table->id();
        $table->boolean('published')->default(false);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('article_translations', function ($table) {
        createDefaultTranslationsTableFields($table, 'article');
        $table->string('title')->nullable();
    });
}

/** The form payload for both locales, with only the English version published. */
function seoForm(array $metadata): array
{
    return $metadata + [
        'title' => ['en' => 'Hello', 'it' => 'Ciao'],
        'languages' => [
            ['value' => 'en', 'published' => true],
            ['value' => 'it', 'published' => false],
        ],
    ];
}
