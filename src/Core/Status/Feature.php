<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

/**
 * A feature of the package, as the SEO checklist sees it.
 *
 * Features are listed in config('seo-geo.features'): each entry names its
 * class, so a project can swap one for its own implementation.
 */
interface Feature
{
    /** The key of the feature in config('seo-geo.features'). */
    public function key(): string;

    public function label(): string;

    public function isEnabled(): bool;

    /**
     * Site-wide checks, run only when the feature is enabled.
     *
     * @return list<Check>
     */
    public function checks(): array;

    /**
     * The public files of the feature, shown next to it in the checklist:
     * label => absolute URL.
     *
     * @return array<string, string>
     */
    public function links(): array;

    /** Whether the feature is implemented per model (meta fields, sitemap entries...). */
    public function appliesToModels(): bool;

    /**
     * Checks for one of the models in config('seo-geo.models').
     *
     * @param  class-string  $model
     * @return list<Check>
     */
    public function modelChecks(string $model): array;

    /**
     * What one of the models in config('seo-geo.models') gives this feature,
     * shown under its coverage (the structured data types...); null: nothing.
     *
     * @param  class-string  $model
     */
    public function modelSummary(string $model): ?string;
}
