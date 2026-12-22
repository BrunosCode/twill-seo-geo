<?php

namespace BrunosCode\TwillSeoGeo\NotFound;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use Illuminate\Support\Facades\Schema;

/** The paths answered with a 404, counted in SEO → 404, to redirect. */
class NotFoundFeature extends BaseFeature
{
    public function label(): string
    {
        return '404 log';
    }

    public function checks(): array
    {
        $tableExists = Schema::hasTable('not_found_urls');
        $top = $tableExists
            ? NotFoundUrl::query()->where('hits', '>=', (int) config('seo-geo.features.not_found.hits_to_check', 10))
                ->orderByDesc('hits')->limit(5)->get()
            : collect();

        return [
            Check::that('The not_found_urls table exists', $tableExists, 'Run the migrations.'),
            Check::that(
                'No 404 with many hits',
                $top->isEmpty(),
                'Redirect them from SEO → 404, or ignore them: '.$top->map(fn (NotFoundUrl $url) => $url->path.' ('.$url->hits.')')->implode(', ').'.',
            ),
        ];
    }
}
