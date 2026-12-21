<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

/**
 * A per-model feature: a model implements it with HasFakeSeo and FakeSeoTrait.
 */
class FakeModelFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Fake meta';
    }

    public function checks(): array
    {
        return [Check::that('Fake site-wide check', true)];
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        return [
            Check::that('Implements HasFakeSeo', is_a($model, HasFakeSeo::class, true)),
            Check::that('Uses FakeSeoTrait', in_array(FakeSeoTrait::class, class_uses_recursive($model), true)),
        ];
    }
}
