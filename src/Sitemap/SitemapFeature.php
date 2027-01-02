<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\LaravelSeoGeo\Sitemap\Linkable;
use BrunosCode\LaravelSeoGeo\Sitemap\SitemapFeature as BaseSitemapFeature;
use BrunosCode\LaravelSeoGeo\Status\Check;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use Illuminate\Support\Str;

/** The sitemap of laravel-seo-geo, kept in sync by the Twill repositories. */
class SitemapFeature extends BaseSitemapFeature
{
    public function modelChecks(string $model): array
    {
        $repository = Str::replaceLast('\\Models\\', '\\Repositories\\', $model).'Repository';

        return [
            Check::that(
                'Model implements Linkable',
                is_subclass_of($model, Linkable::class),
                'Implement '.Linkable::class.' on '.$model.'.',
            ),
            Check::that(
                'Repository uses HandleSitemap',
                class_exists($repository) && in_array(HandleSitemap::class, class_uses_recursive($repository), true),
                class_exists($repository)
                    ? 'Add '.HandleSitemap::class.' to '.$repository.'.'
                    : 'Repository '.$repository.' not found.',
            ),
        ];
    }
}
