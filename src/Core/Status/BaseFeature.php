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

    public function appliesToModels(): bool
    {
        return false;
    }

    public function modelChecks(string $model): array
    {
        return [];
    }

    protected function option(string $name, mixed $default = null): mixed
    {
        return $this->config[$name] ?? $default;
    }
}
