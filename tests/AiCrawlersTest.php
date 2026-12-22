<?php

use BrunosCode\TwillSeoGeo\Core\Robots\AiCrawlers;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->file = sys_get_temp_dir().'/seo-geo-robots-'.uniqid().'.txt';
    File::put($this->file, "User-agent: *\nDisallow: /admin\n");
    app()->detectEnvironment(fn () => 'production');
    config(['seo-geo.features.robots.file' => $this->file]);
});

afterEach(fn () => File::delete($this->file));

it('adds nothing while every AI crawler is allowed', function () {
    $this->get('/robots.txt')->assertOk()->assertContent("User-agent: *\nDisallow: /admin\n");
});

it('closes the site to the disallowed kinds and crawlers', function () {
    config([
        'seo-geo.features.robots.ai_crawlers.training' => 'disallow',
        'seo-geo.features.robots.ai_crawlers.overrides' => ['CCBot' => 'allow', 'PerplexityBot' => 'disallow'],
    ]);

    $robots = $this->get('/robots.txt')->assertOk()->getContent();

    expect($robots)->toStartWith("User-agent: *\nDisallow: /admin\n\n# AI crawlers")
        ->toContain("User-agent: GPTBot\nDisallow: /\n")
        ->toContain("User-agent: PerplexityBot\nDisallow: /\n")
        ->not->toContain('User-agent: CCBot')
        ->not->toContain('User-agent: OAI-SearchBot');
});

it('keeps the AI groups out of the non-indexable environments', function () {
    app()->detectEnvironment(fn () => 'staging');
    config(['seo-geo.features.robots.ai_crawlers.training' => 'disallow']);

    $this->get('/robots.txt')->assertContent("User-agent: *\nDisallow: /\n");
});

it('flags the crawlers the project file names too', function () {
    config(['seo-geo.features.robots.ai_crawlers.training' => 'disallow']);
    File::put($this->file, "User-agent: *\nDisallow:\n\nuser-agent: GPTBot\nDisallow: /private\n");

    expect((new AiCrawlers(config('seo-geo.features.robots.ai_crawlers')))->namedIn(File::get($this->file)))->toBe(['GPTBot']);

    app()->forgetInstance(FeatureRegistry::class);
    $checks = collect(app(FeatureRegistry::class)->get('robots')->checks())->keyBy('label');
    expect($checks['The robots.txt file leaves the AI crawlers to the package']->passed)->toBeFalse()
        ->and($checks->keys()->first(fn ($label) => str_starts_with($label, 'AI crawlers closed out: GPTBot')))->not->toBeNull();
});
