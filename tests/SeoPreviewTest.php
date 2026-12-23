<?php

use A17\Twill\Services\Forms\BladePartial;
use BrunosCode\TwillSeoGeo\Core\Head\Advice;
use BrunosCode\TwillSeoGeo\Core\Head\SeoAdvice;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Meta\SeoPreview;
use BrunosCode\TwillSeoGeo\Sitemap\SeoDuplicates;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    config(['app.name' => 'Demo site', 'seo-geo.models' => [Article::class]]);
    $this->repository = app(ArticleRepository::class);
});

/** @return array<string, string> message => level */
function advice(SeoData $seo, ?string $ownUrl = 'https://example.test/en/hello'): array
{
    return collect((new SeoAdvice)->for($seo, $ownUrl))->mapWithKeys(fn (Advice $advice) => [$advice->message => $advice->level])->all();
}

function article(ArticleRepository $repository, string $title, array $metadata = []): Article
{
    return $repository->create($metadata + [
        'published' => true,
        'title' => ['en' => $title],
        'languages' => [['value' => 'en', 'published' => true]],
    ]);
}

it('advises on the lengths of the title and the description', function () {
    expect(advice(new SeoData(title: 'A title of a good length, forty chars', description: str_repeat('a', 80), ogImage: 'https://example.test/i.jpg')))->toBe([
        'Title length fine (37 characters).' => Advice::OK,
        'Description length fine (80 characters).' => Advice::OK,
        'Social image set.' => Advice::OK,
    ])->and(advice(new SeoData(title: 'Short', description: str_repeat('a', 200))))->toMatchArray([
        'Title short (5 characters): aim for 30–60.' => Advice::WARNING,
        'Description long (200 characters): search engines may cut it after about 160.' => Advice::WARNING,
        'No social image, and no default image in SEO → Settings: shares show no image.' => Advice::WARNING,
    ])->and(advice(new SeoData))->toHaveKeys([
        'No title: search engines show the site name, or a text of their choice.',
        'No description: search engines pick a text from the page.',
    ])->and((new SeoAdvice(['title' => [10, 20]]))->range('title'))->toBe([10, 20]);
});

it('advises on noindex, nofollow, a canonical elsewhere and a page not public', function () {
    expect(advice(new SeoData(title: 'Hello', noindex: true, nofollow: true, canonicalUrl: 'https://example.test/en/other')))->toMatchArray([
        'noindex: search engines and AI assistants leave this page out, and so do the sitemap and llms.txt.' => Advice::WARNING,
        'nofollow: search engines don\'t follow the links of this page.' => Advice::INFO,
        'The canonical URL is another page (https://example.test/en/other): search engines show that one instead.' => Advice::INFO,
    ])->and(advice(new SeoData(title: 'Hello', canonicalUrl: 'https://example.test/en/hello/')))->not->toHaveKey('The canonical URL is another page (https://example.test/en/hello/): search engines show that one instead.')
        ->and(advice(new SeoData(title: 'Hello'), null))->toHaveKey('Not public in this locale: unpublished, or not published in this language.');
});

it('keeps the title and the description of each sitemap URL', function () {
    article($this->repository, 'Hello', ['metadata[description]' => ['en' => 'A greeting.']]);

    expect(SitemapItem::query()->first()->only(['title', 'description']))->toBe(['title' => 'Hello - Demo site', 'description' => 'A greeting.']);
});

it('finds the pages sharing a title or a description', function () {
    $first = article($this->repository, 'Hello', ['metadata[description]' => ['en' => 'Same text.']]);
    article($this->repository, 'Hello', ['metadata[description]' => ['en' => 'Same text.']]);
    article($this->repository, 'Other', ['metadata[description]' => ['en' => 'Same text.']]);
    $duplicates = app(SeoDuplicates::class);

    expect($duplicates->of($first))->toBe(['en' => [
        'title' => ['http://localhost/en/articles/hello'],
        'description' => ['http://localhost/en/articles/hello', 'http://localhost/en/articles/other'],
    ]])->and($duplicates->all('description'))->toBe([['locale' => 'en', 'value' => 'Same text.', 'pages' => 3]])
        ->and($duplicates->all('title'))->toBe([['locale' => 'en', 'value' => 'Hello - Demo site', 'pages' => 2]]);

    $checks = collect(app(FeatureRegistry::class)->get('meta')->checks())->keyBy('label');

    expect($checks['No two pages with the same title']->passed)->toBeFalse()
        ->and($checks['No two pages with the same title']->detail)->toBe('en: "Hello - Demo site" (2 pages). Write a meta title for each.')
        ->and($checks['No two pages with the same description']->passed)->toBeFalse();
});

it('previews each locale of a record with its advice and duplicates', function () {
    $article = $this->repository->create([
        'published' => true,
        'title' => ['en' => 'Hello', 'it' => 'Ciao'],
        'languages' => [['value' => 'en', 'published' => true], ['value' => 'it', 'published' => true]],
        'metadata[description]' => ['en' => 'A greeting.'],
    ]);
    article($this->repository, 'Hello');

    $previews = collect(app(SeoPreview::class)->for($article->fresh()))->keyBy('locale');

    expect($previews->keys()->all())->toBe(['en', 'it'])
        ->and($previews['en'])->toMatchArray(['url' => 'http://localhost/en/articles/hello', 'title' => 'Hello - Demo site', 'description' => 'A greeting.', 'ogTitle' => 'Hello - Demo site'])
        ->and(collect($previews['en']['advice'])->pluck('message'))->toContain('Same title as http://localhost/en/articles/hello: search engines can\'t tell the pages apart.')
        ->and($previews['it']['title'])->toBe('Ciao - Demo site')
        ->and(app(SeoPreview::class)->for(new Article))->toBe([]);
});

it('renders the preview escaped, and asks to save a new record', function () {
    // The fallback title strips tags; a meta title is kept as written.
    $article = article($this->repository, 'Hello', ['metadata[title]' => ['en' => '<script>alert(1)</script>']]);

    $html = view('twill-seo-geo::fields.preview', ['item' => $article->fresh()])->render();

    expect($html)->toContain('data-seo-geo-serp')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)')
        ->and(view('twill-seo-geo::fields.preview', ['item' => new Article])->render())->toContain('data-seo-geo-preview="none"');
});

it('puts the preview first in the SEO fieldset', function () {
    expect(SeoFieldset::make()->fields[0])->toBeInstanceOf(BladePartial::class);
});
