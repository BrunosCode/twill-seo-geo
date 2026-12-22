<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

/** schema.org JSON-LD in the head: organization, site, page, article, breadcrumbs. */
class StructuredDataFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Structured data';
    }

    public function checks(): array
    {
        $organization = (array) $this->option('organization', []);
        $name = $organization['name'] ?? app(SiteDefaults::class)->siteName();
        $search = $this->option('search_url');

        return [
            Check::that('The organization has a name', is_string($name) && $name !== '', 'Set organization.name, or the site name.'),
            Check::that('The organization has a logo', ! empty($organization['logo']), 'Set organization.logo: Google shows it next to the results.'),
            Check::that(
                'The site search is described',
                $search === null || (is_string($search) && str_contains($search, '{search_term_string}')),
                'search_url needs the {search_term_string} placeholder, e.g. /search?q={search_term_string}.',
            ),
        ];
    }

    protected function deducedLinks(): array
    {
        $home = rtrim((string) config('app.url'), '/').'/';

        return [
            'Rich Results Test' => 'https://search.google.com/test/rich-results?url='.rawurlencode($home),
            'Schema Markup Validator' => 'https://validator.schema.org/#url='.rawurlencode($home),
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
                'Model implements ProvidesSeoData (its WebPage)',
                is_subclass_of($model, ProvidesSeoData::class),
                'Implement '.ProvidesSeoData::class.' on '.$model.'.',
            ),
            Check::that(
                'Model says what it is ($structuredDataType or ProvidesStructuredData)',
                property_exists($model, 'structuredDataType') || is_subclass_of($model, ProvidesStructuredData::class),
                'Set $structuredDataType (Article, Product...) or implement '.ProvidesStructuredData::class.' on '.$model.'.',
            ),
        ];
    }
}
