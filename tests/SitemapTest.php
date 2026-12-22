<?php

use A17\Twill\Services\Forms\Fields\Browser;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Sitemap\Events\SitemapUrlChanged;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\PlainArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    config(['seo-geo.models' => [Article::class]]);
    $this->repository = app(ArticleRepository::class);
});

/** Both locales published, unlike seoForm(). */
function bothLocales(array $fields = []): array
{
    return $fields + [
        'published' => true,
        'title' => ['en' => 'Hello', 'it' => 'Ciao'],
        'languages' => [
            ['value' => 'en', 'published' => true],
            ['value' => 'it', 'published' => true],
        ],
    ];
}

function sitemapUrls(): array
{
    return SitemapItem::query()->orderBy('locale')->pluck('url', 'locale')->all();
}

it('adds the URLs of a published record when saved, in its published locales', function () {
    $this->repository->create(seoForm(['published' => true]));

    expect(sitemapUrls())->toBe(['en' => 'http://localhost/en/articles/hello']);
});

it('follows the locales and the publication of the record', function () {
    $article = $this->repository->create(bothLocales());
    expect(sitemapUrls())->toBe(['en' => 'http://localhost/en/articles/hello', 'it' => 'http://localhost/it/articles/ciao']);

    $this->repository->update($article->id, seoForm(['published' => true]));
    expect(sitemapUrls())->toBe(['en' => 'http://localhost/en/articles/hello']);

    $this->repository->update($article->id, seoForm(['published' => false]));
    expect(sitemapUrls())->toBe([]);
});

it('follows the publish switch of the listing', function () {
    $article = $this->repository->create(bothLocales(['published' => false]));
    expect(sitemapUrls())->toBe([]);

    $this->repository->updateBasic($article->id, ['published' => true]);
    expect(sitemapUrls())->toHaveCount(2);

    $this->repository->updateBasic([$article->id], ['published' => false]);
    expect(sitemapUrls())->toBe([]);
});

it('removes the URLs of a deleted record and adds them back on restore', function () {
    $article = $this->repository->create(bothLocales());

    $this->repository->delete($article->id);
    expect(sitemapUrls())->toBe([]);

    $this->repository->restore($article->id);
    expect(sitemapUrls())->toHaveCount(2);
});

it('adds the URLs of a duplicate', function () {
    $article = $this->repository->create(bothLocales());

    $copy = $this->repository->duplicate($article->id);

    expect(SitemapItem::query()->of($copy)->pluck('locale')->sort()->values()->all())->toBe(['en', 'it']);
});

it('tells when the URL of a visible page changes', function () {
    Event::fake([SitemapUrlChanged::class]);
    $article = $this->repository->create(bothLocales());

    $this->repository->update($article->id, bothLocales(['title' => ['en' => 'Hello world', 'it' => 'Ciao']]));

    expect(sitemapUrls()['en'])->toBe('http://localhost/en/articles/hello-world');
    Event::assertDispatchedTimes(SitemapUrlChanged::class, 1);
    Event::assertDispatched(fn (SitemapUrlChanged $event) => $event->locale === 'en'
        && $event->oldUrl === 'http://localhost/en/articles/hello'
        && $event->newUrl === 'http://localhost/en/articles/hello-world'
        && $event->wasIncluded
        && $event->record->is($article));
});

it('tells nothing for a page that was not visible', function () {
    Event::fake([SitemapUrlChanged::class]);
    $article = $this->repository->create(bothLocales(['published' => false]));

    $this->repository->update($article->id, bothLocales(['title' => ['en' => 'Hello world', 'it' => 'Ciao']]));

    Event::assertNotDispatched(SitemapUrlChanged::class);
});

it('keeps a URL an editor left out of the sitemap out, also when it changes', function () {
    Event::fake([SitemapUrlChanged::class]);
    $article = $this->repository->create(bothLocales());
    SitemapItem::query()->where('locale', 'en')->update(['published' => false]);

    $this->repository->update($article->id, bothLocales(['title' => ['en' => 'Hello world', 'it' => 'Ciao']]));

    expect(SitemapItem::query()->where('locale', 'en')->first())
        ->url->toBe('http://localhost/en/articles/hello-world')
        ->published->toBeFalse();
    Event::assertDispatched(fn (SitemapUrlChanged $event) => ! $event->wasIncluded);
});

it('serves the index and a sitemap per locale with the alternates', function () {
    $this->repository->create(bothLocales());
    $this->repository->create(seoForm(['published' => true, 'title' => ['en' => 'Only english']]));
    SitemapItem::query()->where('url', 'like', '%only-english')->update(['last_modified_at' => '2026-12-01 10:00:00']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>http://localhost/sitemap-en.xml</loc>', false)
        ->assertSee('<loc>http://localhost/sitemap-it.xml</loc>', false);

    $xml = simplexml_load_string($this->get('/sitemap-en.xml')->assertOk()->getContent());
    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $xml->registerXPathNamespace('xhtml', 'http://www.w3.org/1999/xhtml');

    expect(array_map('strval', $xml->xpath('//s:url/s:loc')))->toBe([
        'http://localhost/en/articles/hello',
        'http://localhost/en/articles/only-english',
    ])
        ->and(array_map('strval', $xml->xpath('//s:url[1]/xhtml:link/@hreflang')))->toBe(['en', 'it', 'x-default'])
        ->and(array_map('strval', $xml->xpath('//s:url[1]/xhtml:link/@href')))->toBe(['http://localhost/en/articles/hello', 'http://localhost/it/articles/ciao', 'http://localhost/en/articles/hello'])
        ->and($xml->xpath('//s:url[2]/xhtml:link'))->toBe([])
        ->and((string) $xml->xpath('//s:url[2]/s:lastmod')[0])->toBe('2026-12-01T10:00:00+00:00');
});

it('leaves out the URLs editors left out, and unknown locales', function () {
    $this->repository->create(bothLocales());
    SitemapItem::query()->where('locale', 'it')->update(['published' => false]);

    $this->get('/sitemap.xml')->assertDontSee('sitemap-it.xml');
    $this->get('/sitemap-it.xml')->assertNotFound();
    $this->get('/sitemap-en.xml')->assertOk()->assertDontSee('xhtml:link', false);
});

it('syncs every record from the command, and drops the rows of records gone', function () {
    $article = $this->repository->create(bothLocales());
    DB::table('article_translations')->where('locale', 'en')->update(['title' => 'Renamed']); // a change the repository didn't see
    SitemapItem::create(['published' => true, 'sitemapable_type' => (new Article)->getMorphClass(), 'sitemapable_id' => 999, 'locale' => 'en', 'url' => 'http://localhost/gone']);

    $this->artisan('seo-geo:sitemap:sync')->assertSuccessful();

    expect(sitemapUrls())->toBe(['en' => 'http://localhost/en/articles/renamed', 'it' => 'http://localhost/it/articles/ciao']);
});

it('lists the URLs of a record in its SEO browser', function () {
    $article = $this->repository->create(bothLocales());
    SitemapItem::query()->where('locale', 'it')->update(['published' => false]);

    $items = $this->repository->getFormFields($article->fresh())['browsers'][SitemapItem::BROWSER_FIELD];

    expect($items)->toHaveCount(2)
        ->and($items[0]['name'])->toBe('EN · http://localhost/en/articles/hello')
        ->and($items[0]['edit'])->toBe('http://localhost/en/articles/hello')
        ->and($items[1]['name'])->toBe('IT · http://localhost/it/articles/ciao (left out of the sitemap)');
});

it('puts the sitemap browser in the SEO fieldset, read only', function () {
    $browser = collect(SeoFieldset::make()->fields)->first(fn ($field) => $field instanceof Browser && str_contains($field->render()->render(), SitemapItem::BROWSER_FIELD));

    expect($browser)->not->toBeNull();
    expect($browser->render()->render())->toContain(SitemapItem::BROWSER_FIELD);
});

it('leaves the sitemap browser out when the sitemap is disabled', function () {
    config(['seo-geo.features.sitemap.enabled' => false]);
    app()->forgetInstance(FeatureRegistry::class);

    expect(collect(SeoFieldset::make()->fields)->contains(fn ($field) => $field instanceof Browser && str_contains($field->render()->render(), SitemapItem::BROWSER_FIELD)))->toBeFalse();
});

it('checks the sitemap and the models', function () {
    $feature = app(FeatureRegistry::class)->get('sitemap');
    $checks = collect($feature->checks())->keyBy('label');

    expect($checks['The sitemap_items table exists']->passed)->toBeTrue()
        ->and($checks['/sitemap.xml is served by the package']->passed)->toBeTrue()
        ->and($checks['The sitemap has URLs']->passed)->toBeFalse()
        ->and(collect($feature->modelChecks(Article::class))->every->passed)->toBeTrue()
        ->and(collect($feature->modelChecks(PlainArticle::class))->contains->passed)->toBeFalse();
});
