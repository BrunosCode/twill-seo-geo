<?php

use A17\Twill\Models\Block;
use BrunosCode\LaravelSeoGeo\Head\ProvidesSeoData;
use BrunosCode\LaravelSeoGeo\Head\SeoContext;
use BrunosCode\LaravelSeoGeo\Head\SeoData;
use BrunosCode\LaravelSeoGeo\Status\FeatureRegistry;
use BrunosCode\LaravelSeoGeo\StructuredData\PageTypes;
use BrunosCode\LaravelSeoGeo\StructuredData\ProvidesStructuredData;
use BrunosCode\LaravelSeoGeo\StructuredData\Schema;
use BrunosCode\TwillSeoGeo\Meta\TwillSettingsSiteDefaults;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\TypedArticle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    config(['app.name' => 'Demo site', 'app.url' => 'https://www.example.test']);
    $this->get('/en/hello');
    app()->setLocale('en');
});

/** @return array<string, array<string, mixed>> The nodes of the page's graph, by @type. */
function graph(): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', Blade::render('<x-seo-geo::head />'), $match);
    $json = json_decode($match[1] ?? 'null', true);

    return collect($json['@graph'] ?? [])->keyBy('@type')->all();
}

it('describes the organization, the site and the page', function () {
    config([
        'seo-geo.features.structured_data.organization.logo' => '/logo.png',
        'seo-geo.features.structured_data.organization.same_as' => ['https://www.linkedin.com/company/demo'],
        'seo-geo.features.structured_data.search_url' => '/search?q={search_term_string}',
    ]);
    app(SeoContext::class)->set(new SeoData(
        title: 'Hello',
        description: 'A page',
        ogImage: 'https://www.example.test/hello.jpg',
        publishedAt: Carbon::parse('2026-12-01 10:00:00', 'UTC'),
    ));

    $graph = graph();

    expect($graph['Organization'])->toMatchArray([
        '@id' => 'https://www.example.test/#organization',
        'name' => 'Demo site',
        'logo' => ['@type' => 'ImageObject', 'url' => 'https://www.example.test/logo.png'],
        'sameAs' => ['https://www.linkedin.com/company/demo'],
    ])
        ->and($graph['WebSite']['potentialAction']['target']['urlTemplate'])->toBe('https://www.example.test/search?q={search_term_string}')
        ->and($graph['WebPage'])->toMatchArray([
            '@id' => 'https://www.example.test/en/hello#webpage',
            'name' => 'Hello',
            'description' => 'A page',
            'inLanguage' => 'en',
            'isPartOf' => ['@id' => 'https://www.example.test/#website'],
            'datePublished' => '2026-12-01T10:00:00+00:00',
        ])
        ->and($graph)->not->toHaveKey('Article');
});

it('adds the article of an editorial page, and its dates to the Open Graph tags', function () {
    app(SeoContext::class)->set(new SeoData(
        title: 'News',
        ogType: 'article',
        schemaType: 'NewsArticle',
        publishedAt: Carbon::parse('2026-12-01 10:00:00', 'UTC'),
        modifiedAt: Carbon::parse('2026-12-02 11:00:00', 'UTC'),
    ));

    $graph = graph();

    expect($graph['NewsArticle'])->toMatchArray([
        'headline' => 'News',
        'mainEntityOfPage' => ['@id' => 'https://www.example.test/en/hello#webpage'],
        'dateModified' => '2026-12-02T11:00:00+00:00',
        'publisher' => ['@id' => 'https://www.example.test/#organization'],
    ])
        ->and($graph)->toHaveKey('WebPage')
        ->and(Blade::render('<x-seo-geo::head />'))
        ->toContain('<meta property="article:published_time" content="2026-12-01T10:00:00+00:00">')
        ->toContain('<meta property="article:modified_time" content="2026-12-02T11:00:00+00:00">');
});

it('adds the breadcrumbs and the page own nodes', function () {
    $page = new class implements ProvidesSeoData, ProvidesStructuredData
    {
        public function seoData(): SeoData
        {
            return new SeoData(title: 'FAQ', breadcrumbs: [
                ['name' => 'Home', 'url' => 'https://www.example.test/'],
                ['name' => 'FAQ', 'url' => 'https://www.example.test/faq'],
            ]);
        }

        public function structuredData(): array
        {
            return [Schema::faq(['Is it free?' => 'Yes.'])];
        }
    };

    app(SeoContext::class)->for($page)->addStructuredData(['@type' => 'Event', 'name' => 'Launch']);
    $graph = graph();

    expect($graph['BreadcrumbList']['itemListElement'][1])->toBe(['@type' => 'ListItem', 'position' => 2, 'name' => 'FAQ', 'item' => 'https://www.example.test/faq'])
        ->and($graph['WebPage']['breadcrumb'])->toBe(['@id' => 'https://www.example.test/en/hello#breadcrumb'])
        ->and($graph['FAQPage']['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Yes.')
        ->and($graph['Event']['name'])->toBe('Launch');
});

it('names the page and the article without the site name of the title', function () {
    config(['seo-geo.features.structured_data.organization.name' => 'Demo']);
    app(SeoContext::class)->set(new SeoData(title: 'News - Demo site', name: 'News', schemaType: 'BlogPosting'));

    $graph = graph();

    expect($graph['WebPage']['name'])->toBe('News')
        ->and($graph['BlogPosting']['headline'])->toBe('News')
        ->and(app(SeoContext::class)->resolve()->title)->toBe('News - Demo site');
});

it('keeps a closing script tag in a title inside the JSON', function () {
    app(SeoContext::class)->set(new SeoData(title: '</script><script>alert(1)</script>'));

    $html = Blade::render('<x-seo-geo::head />');

    expect(substr_count($html, '</script>'))->toBe(1)
        ->and(graph()['WebPage']['name'])->toBe('</script><script>alert(1)</script>');
});

it('prints no JSON-LD when the feature is off', function () {
    config(['seo-geo.features.structured_data.enabled' => false]);

    expect(Blade::render('<x-seo-geo::head />'))->not->toContain('application/ld+json');
});

it('checks the organization and links the validators', function () {
    app()->forgetInstance(FeatureRegistry::class);
    $feature = app(FeatureRegistry::class)->get('structured_data');
    $checks = collect($feature->checks())->keyBy('label');

    expect($checks['The organization has a name']->passed)->toBeTrue()
        ->and($checks['The organization has a logo']->passed)->toBeFalse()
        ->and($feature->links()['Rich Results Test'])->toBe('https://search.google.com/test/rich-results?url=https%3A%2F%2Fwww.example.test%2F')
        ->and(collect($feature->modelChecks(Article::class))->first()->passed)->toBeTrue();
});

it('sums up the types of each model in the checklist', function () {
    $feature = app(FeatureRegistry::class)->get('structured_data');
    $post = new class implements ProvidesSeoData
    {
        public $structuredDataType = 'BlogPosting';

        public function seoData(): SeoData
        {
            return new SeoData;
        }
    };
    $unread = new class implements ProvidesSeoData, ProvidesStructuredData
    {
        public function seoData(): SeoData
        {
            return new SeoData;
        }

        public function structuredData(): array
        {
            return [['@type' => 'Product']];
        }
    };

    expect($feature->modelSummary(Article::class))->toBe('WebPage')
        ->and($feature->modelSummary($post::class))->toBe('WebPage + BlogPosting')
        ->and($feature->modelSummary($unread::class))->toBe('WebPage + its own nodes (none on its first record)')
        ->and($feature->modelSummary(TypedArticle::class))->toBe('WebPage | AboutPage | ContactPage')
        ->and($feature->modelSummary(stdClass::class))->toBeNull();
});

it('reads the own node types from the first record of the model', function () {
    createArticlesTables();
    $product = new class extends Article implements ProvidesStructuredData
    {
        public $structuredDataType = 'ItemPage';

        public function structuredData(): array
        {
            return [['@type' => 'Product'], ['@type' => ['Product', 'Thing']], Schema::faq(['Q?' => 'A.'])];
        }
    };
    $product::query()->create(['published' => true]);

    expect(app(FeatureRegistry::class)->get('structured_data')->modelSummary($product::class))
        ->toBe('ItemPage + Product + Thing + FAQPage');
});

it('describes a local business with its contacts, address and hours', function () {
    config(['seo-geo.features.structured_data.organization' => [
        'type' => 'Store',
        'name' => 'Demo shop',
        'legal_name' => 'Demo S.r.l.',
        'email' => 'info@example.test',
        'telephone' => '+39 02 1234567',
        'vat_id' => 'IT01234567890',
        'address' => ['street' => 'Via Roma 1', 'postal_code' => '20121', 'city' => 'Milano', 'country' => 'IT'],
        'opening_hours' => ['Mo-Fr 09:00-18:00'],
    ]]);
    app(SeoContext::class)->set(new SeoData(title: 'Hello'));

    expect(graph()['Store'])->toMatchArray([
        'name' => 'Demo shop',
        'legalName' => 'Demo S.r.l.',
        'email' => 'info@example.test',
        'telephone' => '+39 02 1234567',
        'vatID' => 'IT01234567890',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Via Roma 1', 'postalCode' => '20121', 'addressLocality' => 'Milano', 'addressCountry' => 'IT'],
        'openingHours' => ['Mo-Fr 09:00-18:00'],
    ]);
});

it('takes the organization from the SEO settings over the config', function () {
    config(['seo-geo.features.structured_data.organization' => [
        'type' => 'Organization',
        'name' => 'From the config',
        'logo' => '/config-logo.png',
        'same_as' => ['https://www.linkedin.com/company/config'],
        'address' => ['city' => 'Roma', 'country' => 'IT'],
    ]]);
    $block = Mockery::mock(Block::class)->makePartial();
    $block->content = [
        'organization_type' => 'LocalBusiness',
        'organization_name' => 'From the settings',
        'organization_same_as' => "https://www.instagram.com/demo\n\nhttps://www.linkedin.com/company/demo\n",
        'organization_city' => 'Milano',
        'organization_vat_id' => '',
    ];
    $block->shouldReceive('image')->with('organization_logo', 'default', [], true)->andReturn('https://cdn.example.test/logo.png');
    $defaults = new class($block) extends TwillSettingsSiteDefaults
    {
        public function __construct(private Block $block) {}

        protected function settings(): ?Block
        {
            return $this->block;
        }
    };

    expect($defaults->organization())->toBe([
        'type' => 'LocalBusiness',
        'name' => 'From the settings',
        'logo' => 'https://cdn.example.test/logo.png',
        'same_as' => ['https://www.instagram.com/demo', 'https://www.linkedin.com/company/demo'],
        'address' => ['city' => 'Milano'],
    ]);
});

it('picks the default page type of a model', function () {
    $news = new class
    {
        public $structuredDataType = 'NewsArticle';

        public $structuredDataTypes = ['BlogPosting', 'NewsArticle'];
    };

    expect(PageTypes::default(TypedArticle::class))->toBe('WebPage')
        ->and(PageTypes::default($news))->toBe('NewsArticle')
        ->and(PageTypes::resolve($news, 'BlogPosting'))->toBe('BlogPosting')
        ->and(PageTypes::resolve($news, 'Product'))->toBe('NewsArticle')
        ->and(PageTypes::choices(Article::class))->toBe([]);
});

it('checks the page type column when a model offers a choice', function () {
    config(['seo-geo.models' => [TypedArticle::class]]);
    $check = fn () => collect(app(FeatureRegistry::class)->get('structured_data')->checks())->keyBy('label')['The metadata table keeps the page type of the records'];

    expect($check()->passed)->toBeFalse();

    migrateSeoGeo();

    expect($check()->passed)->toBeTrue();
});
