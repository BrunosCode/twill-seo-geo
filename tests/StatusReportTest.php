<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\Coverage;
use BrunosCode\TwillSeoGeo\Core\Status\StatusReport;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\FakeModelFeature;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\FullyImplemented;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\HalfImplemented;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\NotImplemented;

beforeEach(function () {
    config([
        'seo-geo.features' => [
            'robots' => ['enabled' => true, 'class' => RobotsFeature::class],
            'fake' => ['enabled' => true, 'class' => FakeModelFeature::class],
        ],
        'seo-geo.models' => [FullyImplemented::class, HalfImplemented::class, NotImplemented::class],
    ]);
    $this->report = app(StatusReport::class);
});

it('lists only the enabled per-model features as model columns', function () {
    expect(array_keys($this->report->modelFeatures()))->toBe(['fake']);

    config(['seo-geo.features.fake.enabled' => false]);

    expect(app(StatusReport::class)->modelFeatures())->toBe([]);
});

it('derives the coverage of each model from the model checks', function () {
    $feature = $this->report->features()['fake'];

    expect($this->report->coverage($feature, FullyImplemented::class))->toBe(Coverage::Implemented)
        ->and($this->report->coverage($feature, HalfImplemented::class))->toBe(Coverage::Partial)
        ->and($this->report->coverage($feature, NotImplemented::class))->toBe(Coverage::Missing);
});

it('runs no checks for a model class that does not exist', function () {
    $feature = $this->report->features()['fake'];

    expect($this->report->modelExists('App\Models\Missing'))->toBeFalse()
        ->and($this->report->modelChecks($feature, 'App\Models\Missing'))->toBe([]);
});

it('runs no site-wide checks for a disabled feature', function () {
    config(['seo-geo.features.robots.enabled' => false]);
    $report = app(StatusReport::class);

    expect($report->checks($report->features()['robots']))->toBe([]);
});

it('lists each configured model once', function () {
    config(['seo-geo.models' => [FullyImplemented::class, FullyImplemented::class]]);

    expect(app(StatusReport::class)->models())->toBe([FullyImplemented::class]);
});

it('counts a model with no checks as missing', function () {
    expect(Coverage::of([]))->toBe(Coverage::Missing)
        ->and(Coverage::of([Check::that('a', true)]))->toBe(Coverage::Implemented);
});
