<?php

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Hreflang\Hreflang;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\PlainArticle;
use Illuminate\Support\Facades\Blade;

const BOTH = ['en' => 'http://localhost/en/hello', 'it' => 'http://localhost/it/ciao'];

beforeEach(function () {
    $this->get('/en/hello?utm_source=x');
    app()->setLocale('en');
});

function hreflangLinks(): array
{
    preg_match_all('/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/', Blade::render('<x-seo-geo::head />'), $matches);

    return array_combine($matches[1], $matches[2]);
}

it('links the page in every locale, with x-default', function () {
    config(['app.fallback_locale' => 'it']);
    app(SeoContext::class)->set(new SeoData(alternates: BOTH));

    expect(hreflangLinks())->toBe([
        'en' => 'http://localhost/en/hello',
        'it' => 'http://localhost/it/ciao',
        'x-default' => 'http://localhost/it/ciao',
    ]);
});

it('uses the configured codes and x-default', function () {
    config(['seo-geo.features.hreflang.codes' => ['it' => 'it-IT'], 'seo-geo.features.hreflang.x_default' => false]);
    app(SeoContext::class)->set(new SeoData(alternates: BOTH));

    expect(hreflangLinks())->toBe(['en' => 'http://localhost/en/hello', 'it-IT' => 'http://localhost/it/ciao']);
});

it('leaves the links out when they would contradict the page', function (SeoData $data) {
    app(SeoContext::class)->set($data);

    expect(hreflangLinks())->toBe([]);
})->with([
    'one locale only' => fn () => new SeoData(alternates: ['en' => 'http://localhost/en/hello']),
    'noindex' => fn () => new SeoData(noindex: true, alternates: BOTH),
    'canonical elsewhere' => fn () => new SeoData(canonicalUrl: 'http://localhost/en/other', alternates: BOTH),
    'not visible in the current locale' => fn () => new SeoData(alternates: ['it' => 'http://localhost/it/ciao', 'de' => 'http://localhost/de/hallo']),
]);

it('leaves the links out when the feature is off', function () {
    config(['seo-geo.features.hreflang.enabled' => false]);
    app(SeoContext::class)->set(new SeoData(alternates: BOTH));

    expect(hreflangLinks())->toBe([]);
});

it('takes the alternates of a Linkable subject from its sitemap URLs', function () {
    $page = new class implements Linkable, ProvidesSeoData
    {
        public function sitemapUrls(): array
        {
            return BOTH;
        }

        public function sitemapLastModified(): ?DateTimeInterface
        {
            return null;
        }

        public function seoData(): SeoData
        {
            return new SeoData(title: 'Hello');
        }
    };

    app(SeoContext::class)->for($page);

    expect(hreflangLinks())->toHaveKeys(['en', 'it', 'x-default'])
        ->and(hreflangLinks()['it'])->toBe('http://localhost/it/ciao');
});

it('checks the codes, x-default and the models', function () {
    config(['seo-geo.features.hreflang.codes' => ['it' => 'italian'], 'seo-geo.features.hreflang.x_default' => 'fr']);
    app()->forgetInstance(FeatureRegistry::class);
    $feature = app(FeatureRegistry::class)->get('hreflang');
    $checks = collect($feature->checks())->keyBy('label');

    expect($checks['Every locale has a valid hreflang code']->passed)->toBeFalse()
        ->and($checks['x-default: fr']->passed)->toBeFalse()
        ->and(collect($feature->modelChecks(Article::class))->every->passed)->toBeTrue()
        ->and(collect($feature->modelChecks(PlainArticle::class))->contains->passed)->toBeFalse()
        ->and(Hreflang::isValidCode('zh-Hant-TW'))->toBeTrue()
        ->and(Hreflang::isValidCode('it_IT'))->toBeFalse();
});
