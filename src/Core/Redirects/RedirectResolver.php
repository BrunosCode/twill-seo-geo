<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

/**
 * Finds the redirect of a path: exact match only, the rules without a locale
 * first, then the ones that prepend it. The query string of the request is
 * kept.
 */
class RedirectResolver
{
    /** @var array<string, RedirectRule>|null */
    private ?array $exact = null;

    /** @var array<string, RedirectRule> */
    private array $prefixed = [];

    /** @param  list<string>  $locales */
    public function __construct(
        private readonly RedirectSource $source,
        private readonly array $locales,
    ) {}

    public function resolve(string $path, ?string $query = null): ?RedirectTarget
    {
        $this->load();
        $path = RedirectRule::path($path);
        $locale = null;
        $rule = $this->exact[$path] ?? null;

        if ($rule === null) {
            [$first, $rest] = array_pad(explode('/', $path, 2), 2, '');

            if (in_array($first, $this->locales, true) && isset($this->prefixed[$rest])) {
                $rule = $this->prefixed[$rest];
                $locale = $first;
            }
        }

        if ($rule === null) {
            return null;
        }

        $url = $rule->targetUrl($locale);

        if ($query !== null && $query !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?').$query;
        }

        return new RedirectTarget($url, $rule->status);
    }

    private function load(): void
    {
        if ($this->exact !== null) {
            return;
        }

        $this->exact = [];

        foreach ($this->source->rules() as $rule) {
            if ($rule->prependLocale) {
                $this->prefixed[$rule->source] ??= $rule;
            } else {
                $this->exact[$rule->source] ??= $rule;
            }
        }
    }
}
