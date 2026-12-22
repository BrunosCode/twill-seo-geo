<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

/**
 * Reads the feature's entry in config('seo-geo.features'): `enabled` plus the
 * feature's own options.
 */
abstract class BaseFeature implements Feature
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected string $key,
        protected array $config = [],
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? false);
    }

    /**
     * The links the feature finds itself (deducedLinks()), with the feature's
     * `links` option over them: an entry adds or replaces a link by label,
     * null removes it. For the files the package doesn't serve, the option
     * is the only source.
     */
    public function links(): array
    {
        $links = array_merge($this->deducedLinks(), (array) $this->option('links', []));

        return array_filter($links, fn ($url) => is_string($url) && $url !== '');
    }

    public function appliesToModels(): bool
    {
        return false;
    }

    public function modelChecks(string $model): array
    {
        return [];
    }

    public function modelSummary(string $model): ?string
    {
        return null;
    }

    /** @return array<string, string> */
    protected function deducedLinks(): array
    {
        return [];
    }

    /**
     * The public URL of a route: app.url plus its path, so the link points
     * to the site even when the admin is on another domain.
     */
    protected function publicUrl(string $route, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($route, $parameters, false);
    }

    protected function option(string $name, mixed $default = null): mixed
    {
        return $this->config[$name] ?? $default;
    }
}
