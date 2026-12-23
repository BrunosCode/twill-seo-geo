<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/**
 * What an editor should know about a page's SEO values: lengths of title
 * and description, a missing social image, noindex, a canonical elsewhere.
 */
class SeoAdvice
{
    /**
     * @param  array{title?: array{int, int}, description?: array{int, int}}  $lengths  field => [min, max] characters
     */
    public function __construct(private readonly array $lengths = []) {}

    /**
     * @param  SeoData  $seo  The page's values, with the fallbacks.
     * @param  string|null  $ownUrl  The page's URL in this locale; null: not public.
     * @return list<Advice>
     */
    public function for(SeoData $seo, ?string $ownUrl): array
    {
        $advice = [
            $this->length('Title', $seo->title, 'title', 'search engines show the site name, or a text of their choice'),
            $this->length('Description', $seo->description, 'description', 'search engines pick a text from the page'),
            $seo->ogImage === null
                ? new Advice(Advice::WARNING, 'No social image, and no default image in SEO → Settings: shares show no image.')
                : new Advice(Advice::OK, 'Social image set.'),
        ];

        if ($seo->noindex) {
            $advice[] = new Advice(Advice::WARNING, 'noindex: search engines and AI assistants leave this page out, and so do the sitemap and llms.txt.');
        }

        if ($seo->nofollow) {
            $advice[] = new Advice(Advice::INFO, 'nofollow: search engines don\'t follow the links of this page.');
        }

        if ($seo->canonicalUrl !== null && $ownUrl !== null && rtrim($seo->canonicalUrl, '/') !== rtrim($ownUrl, '/')) {
            $advice[] = new Advice(Advice::INFO, 'The canonical URL is another page ('.$seo->canonicalUrl.'): search engines show that one instead.');
        }

        if ($ownUrl === null && ! $seo->noindex) {
            $advice[] = new Advice(Advice::INFO, 'Not public in this locale: unpublished, or not published in this language.');
        }

        return $advice;
    }

    /** @return array{int, int} */
    public function range(string $field): array
    {
        $defaults = ['title' => [30, 60], 'description' => [70, 160]];
        $range = $this->lengths[$field] ?? $defaults[$field];

        return [(int) $range[0], (int) $range[1]];
    }

    private function length(string $label, ?string $value, string $field, string $whenMissing): Advice
    {
        if ($value === null || trim($value) === '') {
            return new Advice(Advice::WARNING, "No {$field}: {$whenMissing}.");
        }

        [$min, $max] = $this->range($field);
        $length = mb_strlen($value);

        return match (true) {
            $length > $max => new Advice(Advice::WARNING, "{$label} long ({$length} characters): search engines may cut it after about {$max}."),
            $length < $min => new Advice(Advice::WARNING, "{$label} short ({$length} characters): aim for {$min}–{$max}."),
            default => new Advice(Advice::OK, "{$label} length fine ({$length} characters)."),
        };
    }
}
