<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/**
 * The site defaults from seo-geo.features.head. Each value is a string, or an
 * array keyed by locale. Without a site_name, the site name is app.name.
 */
class ConfigSiteDefaults implements SiteDefaults
{
    public function siteName(): ?string
    {
        return $this->configValue('site_name') ?? $this->text(config('app.name'));
    }

    public function defaultImage(): ?string
    {
        return $this->configValue('default_image');
    }

    public function twitterSite(): ?string
    {
        return $this->configValue('twitter_site');
    }

    public function organization(): array
    {
        return (array) config('seo-geo.features.structured_data.organization', []);
    }

    public function llms(): array
    {
        return [
            'summary' => $this->text(config('seo-geo.features.llms.summary')),
            'details' => $this->text(config('seo-geo.features.llms.details')),
        ];
    }

    public function verifications(): array
    {
        return array_map(fn ($code) => Verification::code($code), (array) config('seo-geo.features.head.verification', []));
    }

    protected function configValue(string $name): ?string
    {
        $value = config("seo-geo.features.head.{$name}");

        if (is_array($value)) {
            $value = $value[app()->getLocale()] ?? null;
        }

        return $this->text($value);
    }

    protected function text(mixed $value): ?string
    {
        return filled($value) && is_string($value) ? $value : null;
    }
}
