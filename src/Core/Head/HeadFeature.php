<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

/**
 * The SEO tags of the <head>, printed by <x-seo-geo::head />.
 *
 * The checklist cannot see whether the layout includes the component or the
 * controllers set the page: it checks the site defaults and the models.
 */
class HeadFeature extends BaseFeature
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(string $key, array $config, protected SiteDefaults $site)
    {
        parent::__construct($key, $config);
    }

    public function label(): string
    {
        return 'Head tags';
    }

    public function checks(): array
    {
        return [
            Check::that('The site name is set', $this->site->siteName() !== null, 'Set the site name: pages without a title use it.'),
            Check::that('A default social image is set', $this->site->defaultImage() !== null, 'Set the default social image: pages without one use it.'),
            Check::that(
                'The site is verified for '.(($verified = $this->verifiedServices()) !== [] ? implode(', ', $verified) : 'no webmaster tool'),
                $verified !== [],
                'Paste the code of Google Search Console, Bing Webmaster Tools... in SEO → Settings: their reports need it.',
            ),
        ];
    }

    /** The webmaster tools of the site, with its home page. */
    protected function deducedLinks(): array
    {
        $home = rtrim((string) config('app.url'), '/').'/';

        return [
            'Google Search Console' => 'https://search.google.com/search-console?resource_id='.rawurlencode($home),
            'Bing Webmaster Tools' => 'https://www.bing.com/webmasters?siteUrl='.rawurlencode($home),
        ];
    }

    /** @return list<string> */
    private function verifiedServices(): array
    {
        $codes = $this->site->verifications();

        return array_values(array_map(
            fn (string $service) => Verification::SERVICES[$service][1],
            array_filter(array_keys(Verification::SERVICES), fn (string $service) => Verification::code($codes[$service] ?? null) !== null),
        ));
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        return [
            Check::that(
                'Model implements ProvidesSeoData',
                is_subclass_of($model, ProvidesSeoData::class),
                'Implement '.ProvidesSeoData::class.' on '.$model.'.',
            ),
        ];
    }
}
