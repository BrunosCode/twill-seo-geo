<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Markdown version of a page at its URL plus ".md", before the routing:
 * the app's routes don't have to know it. The Link header names the HTML
 * page as canonical, so search engines don't index both.
 */
class ServeMarkdownPages
{
    public function __construct(private readonly LlmsSource $source) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $page = Markdown::pagePath(rawurldecode($request->getPathInfo()));
        $markdown = $page !== null ? $this->source->markdown($page) : null;

        if ($markdown === null) {
            return $next($request);
        }

        return response($markdown->content, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Link' => '<'.$markdown->url.'>; rel="canonical"',
        ]);
    }
}
