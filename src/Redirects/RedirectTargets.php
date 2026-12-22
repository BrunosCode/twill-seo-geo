<?php

namespace BrunosCode\TwillSeoGeo\Redirects;

use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * The Twill modules a redirect can lead to, from
 * seo-geo.features.redirects.targets or the Linkable models in seo-geo.models.
 */
class RedirectTargets
{
    /** @return list<array{model: class-string<Model>, module: string, route_prefix: string|null, label: string}> */
    public function all(): array
    {
        $targets = config('seo-geo.features.redirects.targets')
            ?? array_map(fn ($model) => ['model' => $model], (array) config('seo-geo.models', []));

        $all = [];

        foreach ((array) $targets as $target) {
            $model = is_array($target) ? ($target['model'] ?? null) : $target;

            if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, Linkable::class)) {
                continue;
            }

            $module = getModuleNameByModel($model);
            $all[] = [
                'model' => $model,
                'module' => $module,
                'route_prefix' => is_array($target) ? ($target['route_prefix'] ?? null) : null,
                'label' => is_array($target) && isset($target['label']) ? (string) $target['label'] : Str::headline($module),
            ];
        }

        return $all;
    }

    /** The modules of the Twill browser field. */
    public function browserModules(): array
    {
        return array_map(fn (array $target) => [
            'name' => $target['module'],
            'label' => $target['label'],
            'routePrefix' => $target['route_prefix'],
        ], $this->all());
    }

    /** @return array{model: class-string<Model>, module: string, route_prefix: string|null, label: string}|null */
    public function forType(string $type): ?array
    {
        $class = Relation::getMorphedModel($type) ?? $type;

        foreach ($this->all() as $target) {
            if ($target['model'] === $class) {
                return $target;
            }
        }

        return null;
    }
}
