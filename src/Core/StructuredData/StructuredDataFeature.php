<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** schema.org JSON-LD in the head: organization, site, page, article, breadcrumbs. */
class StructuredDataFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Structured data';
    }

    public function checks(): array
    {
        $site = app(SiteDefaults::class);
        $organization = $site->organization();
        $name = $organization['name'] ?? null ?: $site->siteName();
        $search = $this->option('search_url');

        return [
            Check::that('The organization has a name', is_string($name) && $name !== '', 'Set the organization name in SEO → Settings (or organization.name), or the site name.'),
            Check::that('The organization has a logo', ! empty($organization['logo']), 'Set the organization logo in SEO → Settings (or organization.logo): Google shows it next to the results.'),
            Check::that(
                'The metadata table keeps the page type of the records',
                ! $this->anyModelPicksItsType() || (Schema::hasTable('seo_metadata') && Schema::hasColumn('seo_metadata', 'schema_type')),
                'A model has $structuredDataTypes: run the migrations (seo_metadata.schema_type).',
            ),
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
                'Model says what it is ($structuredDataType, $structuredDataTypes or ProvidesStructuredData)',
                property_exists($model, 'structuredDataType') || PageTypes::choices($model) !== [] || is_subclass_of($model, ProvidesStructuredData::class),
                'Set $structuredDataType (Article, Product...), $structuredDataTypes (a choice per record) or implement '.ProvidesStructuredData::class.' on '.$model.'.',
            ),
        ];
    }

    /**
     * The types of the model's page: the page node ($structuredDataType, else
     * WebPage; an editorial type is a WebPage plus the article; the choices
     * of $structuredDataTypes, the default first), then the types of its own
     * nodes, read from its first record.
     */
    public function modelSummary(string $model): ?string
    {
        if (! is_subclass_of($model, ProvidesSeoData::class)) {
            return null;
        }

        $choices = PageTypes::choices($model);
        $page = PageTypes::default($model);
        $types = match (true) {
            // A choice per record: the choices, the default first.
            $choices !== [] => [implode(' | ', array_unique([$page, ...$choices]))],
            in_array($page, StructuredDataGraph::ARTICLE_TYPES, true) => ['WebPage', $page],
            default => [$page],
        };

        if (is_subclass_of($model, ProvidesStructuredData::class)) {
            $own = $this->ownNodeTypes($model);
            $types = [...$types, ...($own ?: ['its own nodes (none on its first record)'])];
        }

        return implode(' + ', array_unique($types));
    }

    /**
     * The @types of the nodes of the model's first record; null when there
     * is no record or it can't be read.
     *
     * @param  class-string  $model
     * @return list<string>|null
     */
    protected function ownNodeTypes(string $model): ?array
    {
        try {
            $record = is_subclass_of($model, Model::class) ? $model::query()->first() : null;

            if (! $record instanceof ProvidesStructuredData) {
                return null;
            }

            return collect($record->structuredData())
                ->flatMap(fn (array $node) => (array) ($node['@type'] ?? []))
                ->filter(fn ($type) => is_string($type) && $type !== '')
                ->unique()
                ->values()
                ->all();
        } catch (Throwable) {
            return null;
        }
    }

    /** Whether a model of seo-geo.models lets its records pick their page type. */
    protected function anyModelPicksItsType(): bool
    {
        foreach ((array) config('seo-geo.models', []) as $model) {
            if (is_string($model) && PageTypes::choices($model) !== []) {
                return true;
            }
        }

        return false;
    }
}
