<?php

use BrunosCode\TwillSeoGeo\Core\Head\HeadFeature;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\PlainArticle;
use Illuminate\Support\Facades\Blade;

function renderHead(): string
{
    return Blade::render('<x-seo-geo::head />');
}

beforeEach(function () {
    config(['app.name' => 'Demo site']);
    $this->get('/whatever?utm_source=x');
});

it('falls back to the site defaults on a page without SEO values', function () {
    $html = renderHead();

    expect($html)
        ->toContain('<title>Demo site</title>')
        ->toContain('<link rel="canonical" href="http://localhost/whatever">')
        ->toContain('<meta property="og:title" content="Demo site">')
        ->toContain('<meta property="og:type" content="website">')
        ->toContain('<meta property="og:url" content="http://localhost/whatever">')
        ->toContain('<meta property="og:site_name" content="Demo site">')
        ->not->toContain('name="description"')
        ->not->toContain('name="robots"')
        ->not->toContain('og:image')
        ->not->toContain('twitter:');
});

it('prints the values the page sets, escaped', function () {
    app(SeoContext::class)->set(new SeoData(
        title: 'Tom & Jerry',
        description: 'A "cat" and a mouse',
        canonicalUrl: 'https://example.com/tom',
        noindex: true,
        ogType: 'article',
        ogImage: 'https://example.com/tom.jpg',
        twitterCard: 'summary_large_image',
    ));

    expect(renderHead())
        ->toContain('<title>Tom &amp; Jerry</title>')
        ->toContain('<meta name="description" content="A &quot;cat&quot; and a mouse">')
        ->toContain('<link rel="canonical" href="https://example.com/tom">')
        ->toContain('<meta name="robots" content="noindex">')
        ->toContain('<meta property="og:title" content="Tom &amp; Jerry">')
        ->toContain('<meta property="og:description" content="A &quot;cat&quot; and a mouse">')
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta property="og:image" content="https://example.com/tom.jpg">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');
});

it('prefers the Open Graph values to the meta ones', function () {
    app(SeoContext::class)->set(new SeoData(title: 'Title', ogTitle: 'Social title', ogDescription: 'Social text'));

    expect(renderHead())
        ->toContain('<title>Title</title>')
        ->toContain('<meta property="og:title" content="Social title">')
        ->toContain('<meta property="og:description" content="Social text">');
});

it('joins noindex and nofollow', function () {
    expect((new SeoData(noindex: true, nofollow: true))->robots())->toBe('noindex, nofollow')
        ->and((new SeoData(nofollow: true))->robots())->toBe('nofollow')
        ->and((new SeoData)->robots())->toBeNull();
});

it('reads the site defaults from the config, per locale', function () {
    config([
        'seo-geo.features.head.site_name' => ['en' => 'Site', 'it' => 'Sito'],
        'seo-geo.features.head.default_image' => 'https://example.com/default.jpg',
        'seo-geo.features.head.twitter_site' => '@demo',
    ]);
    app()->setLocale('it');

    expect(renderHead())
        ->toContain('<title>Sito</title>')
        ->toContain('<meta property="og:image" content="https://example.com/default.jpg">')
        ->toContain('<meta name="twitter:site" content="@demo">');
});

it('checks the site defaults', function () {
    config(['seo-geo.features.head.default_image' => null]);
    $checks = collect(app(FeatureRegistry::class)->get('head')->checks())->keyBy('label');

    expect(app(FeatureRegistry::class)->get('head'))->toBeInstanceOf(HeadFeature::class)
        ->and($checks['The site name is set']->passed)->toBeTrue()
        ->and($checks['A default social image is set']->passed)->toBeFalse();
});

it('checks that a model provides its SEO data', function () {
    $feature = app(FeatureRegistry::class)->get('head');

    expect($feature->modelChecks(Article::class)[0]->passed)->toBeTrue()
        ->and($feature->modelChecks(PlainArticle::class)[0]->passed)->toBeFalse();
});
