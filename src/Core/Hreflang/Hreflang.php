<?php

namespace BrunosCode\TwillSeoGeo\Core\Hreflang;

/**
 * The hreflang links of a page from its URL in each locale: the head and the
 * sitemap use the same codes and x-default.
 */
class Hreflang
{
    /** @param  array<string, mixed>  $config  seo-geo.features.hreflang */
    public function __construct(private readonly array $config = []) {}

    /** The hreflang code of a locale: `codes`, else the locale with "-" ("pt_BR" → "pt-BR"). */
    public function code(string $locale): string
    {
        $codes = (array) ($this->config['codes'] ?? []);

        return is_string($codes[$locale] ?? null) ? $codes[$locale] : str_replace('_', '-', $locale);
    }

    /** The locale x-default points to; null for none. */
    public function xDefaultLocale(): ?string
    {
        $xDefault = $this->config['x_default'] ?? null;

        if ($xDefault === false) {
            return null;
        }

        return is_string($xDefault) ? $xDefault : (string) config('app.fallback_locale');
    }

    /**
     * hreflang code => URL, x-default last; empty for a page in one locale,
     * which has no alternates.
     *
     * @param  array<string, string>  $urls  locale => URL
     * @return array<string, string>
     */
    public function links(array $urls): array
    {
        if (count($urls) < 2) {
            return [];
        }

        $links = [];

        foreach ($urls as $locale => $url) {
            $links[$this->code((string) $locale)] = $url;
        }

        $xDefault = $this->xDefaultLocale();

        if ($xDefault !== null && isset($urls[$xDefault])) {
            $links['x-default'] = $urls[$xDefault];
        }

        return $links;
    }

    /** Whether a code is a language, optionally with a script and/or region: "it", "it-IT", "zh-Hant-TW". */
    public static function isValidCode(string $code): bool
    {
        return (bool) preg_match('/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-([A-Z]{2}|[0-9]{3}))?$/', $code);
    }
}
