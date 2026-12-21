<?php

use BrunosCode\TwillSeoGeo\Tests\TestCase;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class)->in(__DIR__);

function migrateSeoGeo(): void
{
    test()->artisan('migrate', ['--path' => realpath(__DIR__.'/../database/migrations'), '--realpath' => true])->assertSuccessful();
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
