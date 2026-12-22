<?php

namespace BrunosCode\TwillSeoGeo\Core\NotFound;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts the GET and HEAD requests answered with a 404, after the response
 * is sent (terminable middleware), so the visitor doesn't wait for it.
 * Paths matching `ignore` (bot noise, the admin) are left out.
 */
class RecordNotFound
{
    public function __construct(private readonly NotFoundLog $log) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() !== 404 || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return;
        }

        $ignore = (array) config('seo-geo.features.not_found.ignore', []);

        if ($ignore !== [] && $request->is(...$ignore)) {
            return;
        }

        $referer = $request->headers->get('referer');

        $this->log->record('/'.trim($request->decodedPath(), '/'), is_string($referer) ? $referer : null);
    }
}
