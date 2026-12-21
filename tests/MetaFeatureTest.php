<?php

use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\Coverage;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Core\Status\StatusReport;
use BrunosCode\TwillSeoGeo\Meta\MetaFeature;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\PlainArticle;

function metaFeature(): MetaFeature
{
    return app(FeatureRegistry::class)->get('meta');
}

/** @param  list<Check>  $checks */
function byLabel(array $checks): array
{
    return collect($checks)->mapWithKeys(fn (Check $check) => [$check->label => $check])->all();
}

it('is a per-model feature of the default config', function () {
    expect(metaFeature())->toBeInstanceOf(MetaFeature::class)
        ->and(metaFeature()->appliesToModels())->toBeTrue();
});

it('flags the missing tables', function () {
    expect(byLabel(metaFeature()->checks())['The metadata tables exist']->passed)->toBeFalse();
});

it('passes the site-wide checks once migrated', function () {
    $this->artisan('migrate', ['--path' => realpath(__DIR__.'/../database/migrations'), '--realpath' => true]);

    expect(collect(metaFeature()->checks())->every->passed)->toBeTrue();
});

it('sees a model and repository set up for the SEO fields', function () {
    $report = app(StatusReport::class);

    expect($report->coverage(metaFeature(), Article::class))->toBe(Coverage::Implemented);
});

it('says what to add to a model without the SEO fields', function () {
    $checks = byLabel(metaFeature()->modelChecks(PlainArticle::class));

    expect(app(StatusReport::class)->coverage(metaFeature(), PlainArticle::class))->toBe(Coverage::Missing)
        ->and($checks['Model uses HasSeoMetadata']->detail)->toContain('HasSeoMetadata')
        ->and($checks['Repository uses HandleSeoMetadata']->detail)
        ->toBe('Repository BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\PlainArticleRepository not found.');
});
