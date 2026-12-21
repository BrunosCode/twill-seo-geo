<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * The features listed in config('seo-geo.features'), in config order.
 */
class FeatureRegistry
{
    /** @var array<string, Feature>|null */
    private ?array $features = null;

    public function __construct(private Container $container) {}

    /**
     * @return array<string, Feature>
     */
    public function all(): array
    {
        return $this->features ??= $this->build();
    }

    public function get(string $key): ?Feature
    {
        return $this->all()[$key] ?? null;
    }

    public function isEnabled(string $key): bool
    {
        return $this->get($key)?->isEnabled() ?? false;
    }

    /**
     * @return array<string, Feature>
     */
    private function build(): array
    {
        $features = [];

        foreach (config('seo-geo.features', []) as $key => $config) {
            $class = $config['class'] ?? null;

            if (! is_string($class) || ! is_a($class, Feature::class, true)) {
                throw new InvalidArgumentException(
                    "seo-geo.features.{$key}.class must name a class implementing ".Feature::class.'.'
                );
            }

            $features[$key] = $this->container->make($class, ['key' => $key, 'config' => $config]);
        }

        return $features;
    }
}
