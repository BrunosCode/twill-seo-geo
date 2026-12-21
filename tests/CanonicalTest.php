<?php

use BrunosCode\TwillSeoGeo\Core\Canonical\CanonicalUrl;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;

function canonicalOf(string $url): string
{
    return app(CanonicalUrl::class)->for(Request::create($url));
}

it('drops the query string', function () {
    expect(canonicalOf('https://example.com/news?utm_source=x&_charset_=UTF-8&search=pipes'))
        ->toBe('https://example.com/news');
});

it('keeps the pages after the first', function () {
    expect(canonicalOf('https://example.com/news?page=3&utm_source=x'))->toBe('https://example.com/news?page=3')
        ->and(canonicalOf('https://example.com/news?page=1'))->toBe('https://example.com/news')
        ->and(canonicalOf('https://example.com/news?page=abc'))->toBe('https://example.com/news')
        ->and(canonicalOf('https://example.com/news?page[]=2'))->toBe('https://example.com/news');
});

it('keeps the configured parameters, in the order of the config', function () {
    config(['seo-geo.features.canonical.query_parameters' => ['country', 'category']]);

    expect(canonicalOf('https://example.com/news?utm_source=x&category=pipes%20%26%20fittings&page=2&country=it'))
        ->toBe('https://example.com/news?page=2&country=it&category=pipes%20%26%20fittings')
        ->and(canonicalOf('https://example.com/news?category=&country[]=it'))->toBe('https://example.com/news');
});

it('can rename or drop the pagination parameter', function () {
    config(['seo-geo.features.canonical.pagination_parameter' => 'p']);
    expect(canonicalOf('https://example.com/news?p=2&page=2'))->toBe('https://example.com/news?p=2');

    config(['seo-geo.features.canonical.pagination_parameter' => null]);
    expect(canonicalOf('https://example.com/news?p=2&page=2'))->toBe('https://example.com/news');
});

it('leaves the URL as it is when switched off', function () {
    config(['seo-geo.features.canonical.enabled' => false]);

    expect(canonicalOf('https://example.com/news?b=2&a=1'))->toBe('https://example.com/news?a=1&b=2');
});

it('prints the canonical in the head, also as og:url, unless the page sets its own', function () {
    $this->get('/news?page=2&utm_source=x');

    expect(Blade::render('<x-seo-geo::head />'))
        ->toContain('<link rel="canonical" href="http://localhost/news?page=2">')
        ->toContain('<meta property="og:url" content="http://localhost/news?page=2">');

    app(SeoContext::class)->set(new SeoData(canonicalUrl: 'https://example.com/original'));

    expect(Blade::render('<x-seo-geo::head />'))
        ->toContain('<link rel="canonical" href="https://example.com/original">')
        ->toContain('<meta property="og:url" content="https://example.com/original">');
});

it('shows on the checklist which parameters it keeps', function () {
    config(['seo-geo.features.canonical.query_parameters' => ['country']]);

    expect(app(FeatureRegistry::class)->get('canonical')->checks()[0]->label)
        ->toBe('Query parameters kept in the canonical: page > 1, country');
});
