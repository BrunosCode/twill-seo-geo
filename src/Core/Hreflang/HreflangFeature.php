<?php

namespace BrunosCode\TwillSeoGeo\Core\Hreflang;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

/** The same page in the other locales: hreflang links in the head and the sitemap. */
class HreflangFeature extends BaseFeature
{
    public function label(): string
    {
        return 'hreflang';
    }

    public function checks(): array
    {
        $hreflang = new Hreflang($this->config);
        $locales = array_map('strval', (array) (config('translatable.locales') ?? [config('app.locale')]));
        $invalid = array_values(array_filter($locales, fn (string $locale) => ! Hreflang::isValidCode($hreflang->code($locale))));
        $xDefault = $hreflang->xDefaultLocale();

        return [
            Check::that(
                'Every locale has a valid hreflang code',
                $invalid === [],
                'Map '.implode(', ', $invalid).' in seo-geo.features.hreflang.codes to a code like "it" or "it-IT".',
            ),
            Check::that(
                'x-default: '.($xDefault ?? 'none'),
                $xDefault === null || in_array($xDefault, $locales, true),
                'x-default points to a locale the site doesn\'t have: set x_default to one of '.implode(', ', $locales).'.',
            ),
        ];
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        return [
            Check::that(
                'Model implements Linkable (its URL in each locale)',
                is_subclass_of($model, Linkable::class),
                'Implement '.Linkable::class.' on '.$model.'.',
            ),
            Check::that(
                'Model implements ProvidesSeoData (the head reads it)',
                is_subclass_of($model, ProvidesSeoData::class),
                'Implement '.ProvidesSeoData::class.' on '.$model.'.',
            ),
        ];
    }
}
