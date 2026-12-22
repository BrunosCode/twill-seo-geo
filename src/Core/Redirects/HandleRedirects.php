<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects the GET and HEAD requests whose path has a redirect, before the
 * routing: also URLs no route answers any more. Global middleware.
 */
class HandleRedirects
{
    public function __construct(private readonly RedirectResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $except = (array) config('seo-geo.features.redirects.except', []);

        if ($except !== [] && $request->is(...$except)) {
            return $next($request);
        }

        $target = $this->resolver->resolve($request->decodedPath(), $request->getQueryString());

        return $target !== null ? new RedirectResponse($target->url, $target->status) : $next($request);
    }
}
