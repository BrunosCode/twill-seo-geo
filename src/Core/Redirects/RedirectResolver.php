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
        private readonly LinkedUrls $linkedUrls,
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

        $url = $rule !== null ? $this->destination($rule, $locale) : null;

        if ($rule === null || $url === null) {
            return null;
        }

        if ($query !== null && $query !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?').$query;
        }

        return new RedirectTarget($url, $rule->status);
    }

    /**
     * The absolute URL a rule leads to; $matchedLocale is the locale of the
     * request for a rule that prepends it. A linked rule leads to the
     * record's URL in that locale, else in the rule's locale, else in the
     * locale its source starts with, else the app's: null when the record
     * has none there, unless the rule also has a fixed destination.
     */
    public function destination(RedirectRule $rule, ?string $matchedLocale = null): ?string
    {
        if (! $rule->isLinked()) {
            return $rule->targetUrl($matchedLocale);
        }

        $url = $this->linkedUrls->url((string) $rule->linkedType, $rule->linkedId ?? '', $this->localeOf($rule, $matchedLocale));

        if ($url === null && $rule->destination !== '') {
            return $rule->targetUrl($matchedLocale);
        }

        return $url;
    }

    /** @return list<RedirectRule> */
    public function rules(): array
    {
        return $this->source->rules();
    }

    /** @return list<string> */
    public function locales(): array
    {
        return $this->locales;
    }

    private function localeOf(RedirectRule $rule, ?string $matchedLocale): string
    {
        if ($matchedLocale !== null) {
            return $matchedLocale;
        }

        if ($rule->locale !== null && $rule->locale !== '') {
            return $rule->locale;
        }

        $first = explode('/', $rule->source, 2)[0];

        return in_array($first, $this->locales, true) ? $first : (string) config('app.locale');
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
