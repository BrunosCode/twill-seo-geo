<?php

namespace BrunosCode\TwillSeoGeo\Core\Robots;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds X-Robots-Tag: noindex to every response outside the indexable
 * environments. robots.txt only stops crawling: a staging URL linked from
 * elsewhere can still be indexed, and the header keeps it out of results,
 * also for PDFs and images served by Laravel.
 */
class NoindexOutsideIndexableEnvironments
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (app()->environment(config('seo-geo.features.robots.indexable_environments', ['production']))) {
            return $response;
        }

        // Added, not replaced: a header the app set keeps its directives.
        if (! str_contains(strtolower(implode(',', $response->headers->all('x-robots-tag'))), 'noindex')) {
            $response->headers->set('X-Robots-Tag', 'noindex', false);
        }

        return $response;
    }
}
