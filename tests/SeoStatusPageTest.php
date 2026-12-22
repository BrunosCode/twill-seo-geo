<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\StructuredData\StructuredDataFeature;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\FakeModelFeature;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\FullyImplemented;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\HalfImplemented;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;

beforeEach(function () {
    view()->prependNamespace('twill', __DIR__.'/Fixtures/views');
});

it('registers the checklist route in the admin', function () {
    expect(route('admin.seo.status.index'))->toEndWith('/admin/seo/status');
});

it('is behind the Twill admin authentication', function () {
    $this->get(route('admin.seo.status.index'))->assertRedirect();
});

it('shows the features with their checks', function () {
    $this->withoutMiddleware()
        ->get(route('admin.seo.status.index'))
        ->assertOk()
        ->assertSee('robots.txt')
        ->assertSee('/robots.txt is served by the package')
        ->assertSee('No models to check: list them in seo-geo.models.');
});

it('links the public files of the features, on the public URL', function () {
    config(['app.url' => 'https://www.example.test']);

    $this->withoutMiddleware()
        ->get(route('admin.seo.status.index'))
        ->assertOk()
        ->assertSee('href="https://www.example.test/robots.txt"', false)
        ->assertSee('href="https://www.example.test/sitemap.xml"', false);
});

it('takes the links from the config when the package cannot find them', function () {
    $feature = new RobotsFeature('robots', [
        'enabled' => true,
        'links' => ['robots.txt' => null, 'Static robots.txt' => 'https://cdn.example.test/robots.txt'],
    ]);

    expect($feature->links())->toBe(['Static robots.txt' => 'https://cdn.example.test/robots.txt']);
});

it('shows how much of each per-model feature the models implement', function () {
    config([
        'seo-geo.features' => [
            'robots' => ['enabled' => true, 'class' => RobotsFeature::class],
            'fake' => ['enabled' => true, 'class' => FakeModelFeature::class],
        ],
        'seo-geo.models' => [FullyImplemented::class, HalfImplemented::class, 'App\Models\Missing'],
    ]);

    $this->withoutMiddleware()
        ->get(route('admin.seo.status.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'data-model="'.FullyImplemented::class.'"', '>Implemented</span>',
            'data-model="'.HalfImplemented::class.'"', '>Partial</span>', '✗ Uses FakeSeoTrait',
        ], false)
        ->assertSee('Class not found');
});

it('shows what each model gives a feature under its coverage', function () {
    config([
        'seo-geo.features' => ['structured_data' => ['enabled' => true, 'class' => StructuredDataFeature::class]],
        'seo-geo.models' => [Article::class],
    ]);

    $this->withoutMiddleware()
        ->get(route('admin.seo.status.index'))
        ->assertOk()
        ->assertSeeInOrder(['data-model="'.Article::class.'"', '<div style="font-size: 12px; margin-top: 4px;" data-summary>WebPage</div>'], false);
});

it('tells how to enable a disabled feature', function () {
    config(['seo-geo.features.robots.enabled' => false]);

    $this->withoutMiddleware()
        ->get(route('admin.seo.status.index'))
        ->assertSee('Disabled')
        ->assertSee('seo-geo.features.robots.enabled');
});
