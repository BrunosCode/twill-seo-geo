<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

/**
 * What the SEO checklist shows: every configured feature with its site-wide
 * checks, and how much of each per-model feature the configured models implement.
 */
class StatusReport
{
    public function __construct(private FeatureRegistry $features) {}

    /**
     * @return array<string, Feature>
     */
    public function features(): array
    {
        return $this->features->all();
    }

    /**
     * @return list<Check>
     */
    public function checks(Feature $feature): array
    {
        return $feature->isEnabled() ? $feature->checks() : [];
    }

    /**
     * The enabled features that are implemented per model: the columns of the model table.
     *
     * @return array<string, Feature>
     */
    public function modelFeatures(): array
    {
        return array_filter(
            $this->features->all(),
            fn (Feature $feature) => $feature->isEnabled() && $feature->appliesToModels(),
        );
    }

    /**
     * The models listed in config('seo-geo.models').
     *
     * @return list<string>
     */
    public function models(): array
    {
        return array_values(array_unique(config('seo-geo.models', [])));
    }

    public function modelExists(string $model): bool
    {
        return class_exists($model);
    }

    /**
     * @return list<Check>
     */
    public function modelChecks(Feature $feature, string $model): array
    {
        return $this->modelExists($model) ? $feature->modelChecks($model) : [];
    }

    public function summary(Feature $feature, string $model): ?string
    {
        return $this->modelExists($model) ? $feature->modelSummary($model) : null;
    }

    public function coverage(Feature $feature, string $model): Coverage
    {
        return Coverage::of($this->modelChecks($feature, $model));
    }
}
