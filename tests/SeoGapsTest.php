<?php

use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\SeoGaps;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Controllers\ArticleListingController;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\UntranslatedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\UntranslatedArticleRepository;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    config()->set('translatable.locales', ['en', 'it']);
    $this->repository = app(ArticleRepository::class);
    $this->gaps = app(SeoGaps::class);
});

/** Both locales active, as an editor publishing the two languages. */
function seoFormBothLocales(array $metadata): array
{
    return seoForm($metadata + ['languages' => [
        ['value' => 'en', 'published' => true],
        ['value' => 'it', 'published' => true],
    ]]);
}

it('lists the empty SEO fields of a record per active locale', function () {
    $article = $this->repository->create(seoFormBothLocales([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title', 'it' => ''],
        'metadata[description]' => ['en' => 'About'],
    ]));

    expect($this->gaps->of($article->fresh()))->toBe(['it' => ['title', 'description']])
        ->and($this->gaps->describe($article->fresh()))->toBe('it: title, description');
});

it('skips the locales a record is not active in', function () {
    // seoForm() publishes English only.
    $article = $this->repository->create(seoForm([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title'],
        'metadata[description]' => ['en' => 'About'],
    ]));

    expect($this->gaps->of($article->fresh()))->toBe([])
        ->and($this->gaps->describe($article->fresh()))->toBe('Complete')
        ->and($this->gaps->incomplete(Article::query())->count())->toBe(0);
});

it('finds the incomplete records with a query, as the listing filter does', function () {
    $complete = $this->repository->create(seoFormBothLocales([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
        'metadata[description]' => ['en' => 'About', 'it' => 'Descrizione'],
    ]));
    $noItalian = $this->repository->create(seoFormBothLocales([
        'published' => true,
        'metadata[title]' => ['en' => 'Other', 'it' => 'Altro'],
        'metadata[description]' => ['en' => 'About'],
    ]));
    $draft = $this->repository->create(seoFormBothLocales(['published' => false]));

    expect($this->gaps->incomplete(Article::query())->pluck('id')->all())->toEqualCanonicalizing([$noItalian->id, $draft->id])
        ->and($this->gaps->count(Article::class))->toBe([1, 2])
        ->and($this->gaps->of($complete->fresh()))->toBe([]);
});

it('checks the fields of seo-geo.features.meta.required', function () {
    $article = $this->repository->create(seoFormBothLocales([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
    ]));

    config()->set('seo-geo.features.meta.required', ['title']);
    expect($this->gaps->of($article->fresh()))->toBe([])
        ->and($this->gaps->incomplete(Article::query())->count())->toBe(0);

    config()->set('seo-geo.features.meta.required', ['og_image', 'unknown']);
    expect($this->gaps->fields())->toBe(['og_image'])
        ->and($this->gaps->describe($article->fresh()))->toBe('en: social image · it: social image')
        ->and($this->gaps->incomplete(Article::query())->count())->toBe(1);

    config()->set('seo-geo.features.meta.required', []);
    expect($this->gaps->of($article->fresh()))->toBe([])
        ->and($this->gaps->incomplete(Article::query())->count())->toBe(0);
});

it('checks a model without translations in the default locale', function () {
    $repository = app(UntranslatedArticleRepository::class);
    $article = $repository->create(['published' => true, 'metadata[title]' => ['en' => 'SEO title']]);

    expect($this->gaps->of(UntranslatedArticle::find($article->id)))->toBe(['en' => ['description']])
        ->and($this->gaps->incomplete(UntranslatedArticle::query())->count())->toBe(1);
});

it('counts the incomplete published records in the checklist', function () {
    config()->set('seo-geo.models', [Article::class]);
    $meta = app(FeatureRegistry::class)->get('meta');

    $this->repository->create(seoFormBothLocales(['published' => true]));
    expect($meta->modelSummary(Article::class))->toBe('1 of 1 published records with empty SEO fields (title, description)');

    $this->repository->update(Article::first()->id, seoFormBothLocales([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
        'metadata[description]' => ['en' => 'About', 'it' => 'Descrizione'],
    ]));
    expect($meta->modelSummary(Article::class))->toBe('SEO fields (title, description) filled in every published record');
});

it('adds a column and a quick filter to the listing of a controller', function () {
    $this->repository->create(seoFormBothLocales(['published' => true, 'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO']]));

    $controller = new ArticleListingController(app(ArticleRepository::class));

    $column = $controller->columns()->first();
    $filter = $controller->quickFilters()->first();

    expect($column->getKey())->toBe('seo_gaps')
        ->and($column->renderCell(Article::first()))->toBe('en: description · it: description')
        ->and($filter->getQueryString())->toBe('seo-incomplete')
        ->and($filter->toArray()['number'])->toBe(1)
        ->and($filter->applyFilter(Article::query())->count())->toBe(1);
});
