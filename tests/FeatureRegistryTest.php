<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\FakeModelFeature;

it('builds the features listed in config, in config order', function () {
    config(['seo-geo.features' => [
        'fake' => ['enabled' => true, 'class' => FakeModelFeature::class],
        'robots' => ['enabled' => false, 'class' => RobotsFeature::class],
    ]]);

    $features = app(FeatureRegistry::class)->all();

    expect(array_keys($features))->toBe(['fake', 'robots'])
        ->and($features['fake'])->toBeInstanceOf(FakeModelFeature::class)
        ->and($features['fake']->key())->toBe('fake')
        ->and($features['fake']->isEnabled())->toBeTrue()
        ->and($features['robots']->isEnabled())->toBeFalse();
});

it('treats a feature without the enabled key as disabled', function () {
    config(['seo-geo.features' => ['fake' => ['class' => FakeModelFeature::class]]]);

    expect(app(FeatureRegistry::class)->isEnabled('fake'))->toBeFalse();
});

it('treats an unknown feature as disabled', function () {
    expect(app(FeatureRegistry::class)->isEnabled('nope'))->toBeFalse();
});

it('rejects a class that is not a feature', function () {
    config(['seo-geo.features' => ['bad' => ['enabled' => true, 'class' => stdClass::class]]]);

    app(FeatureRegistry::class)->all();
})->throws(InvalidArgumentException::class, 'seo-geo.features.bad.class');
