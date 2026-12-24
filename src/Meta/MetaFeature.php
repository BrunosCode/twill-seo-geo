<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use A17\Twill\Repositories\Behaviors\HandleTranslations;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\SeoMetadataFormHooks;
use BrunosCode\TwillSeoGeo\Sitemap\SeoDuplicates;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The SEO fields of each model, edited in its Twill form.
 *
 * The checklist cannot see whether a form includes the fieldset: it checks
 * the model and its repository.
 */
class MetaFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Meta tags';
    }

    public function checks(): array
    {
        $missingColumns = Schema::hasTable('seo_metadata_translations')
            ? array_diff((new Metadata)->getTranslatedAttributes(), Schema::getColumnListing('seo_metadata_translations'))
            : [];

        $checks = [
            Check::that(
                'The metadata tables exist',
                Schema::hasTable('seo_metadata') && Schema::hasTable('seo_metadata_translations'),
                'Run the migrations.',
            ),
            Check::that(
                'seo_metadata_translations has every translated field',
                $missingColumns === [],
                'Missing columns: '.implode(', ', $missingColumns).'.',
            ),
        ];

        return [...$checks, ...$this->duplicateChecks()];
    }

    /**
     * Pages of the sitemap sharing a title or a description: search engines
     * can't tell them apart.
     *
     * @return list<Check>
     */
    protected function duplicateChecks(): array
    {
        if (! app(FeatureRegistry::class)->isEnabled('sitemap')) {
            return [];
        }

        $duplicates = app(SeoDuplicates::class);

        if (! $duplicates->available()) {
            return [Check::that('The sitemap keeps the title and description of its pages', false, 'Run the migrations, then php artisan seo-geo:sitemap:sync.')];
        }

        return array_map(function (string $field) use ($duplicates) {
            $shared = $duplicates->all($field, 3);

            return Check::that(
                "No two pages with the same {$field}",
                $shared === [],
                implode('; ', array_map(fn (array $row) => $row['locale'].': "'.Str::limit($row['value'], 60).'" ('.$row['pages'].' pages)', $shared)).'. Write a meta '.$field.' for each.',
            );
        }, SeoDuplicates::FIELDS);
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        $repository = $this->repositoryOf($model);

        return [
            Check::that(
                'Model uses HasSeoMetadata',
                in_array(HasSeoMetadata::class, class_uses_recursive($model), true),
                'Add '.HasSeoMetadata::class.' to '.$model.'.',
            ),
            Check::that(
                'Model has the og_image media role',
                isset((new $model)->mediasParams['og_image']),
                'Declare $mediasParams on '.$model.' (with HasMedias) for the social image.',
            ),
            Check::that(
                'Repository uses HandleSeoMetadata',
                class_exists($repository) && in_array(HandleSeoMetadata::class, class_uses_recursive($repository), true),
                class_exists($repository)
                    ? 'Add '.HandleSeoMetadata::class.' to '.$repository.'.'
                    : 'Repository '.$repository.' not found.',
            ),
            Check::that(
                'The SEO hooks run after HandleTranslations',
                $this->seoHooksRunAfterTranslations($repository),
                'In '.$repository.', HandleTranslations comes from a child class or another trait, '
                    .'so it runs after the SEO hooks and drops the translated SEO fields: list it in the class that uses HandleSeoMetadata.',
            ),
        ];
    }

    /**
     * How many published records have empty SEO fields (`required`); the
     * listing of a controller with ListsSeoGaps shows which.
     */
    public function modelSummary(string $model): ?string
    {
        $gaps = app(SeoGaps::class);

        if ($gaps->fields() === []
            || ! in_array(HasSeoMetadata::class, class_uses_recursive($model), true)
            || ! Schema::hasTable('seo_metadata_translations')
            || ! Schema::hasTable((new $model)->getTable())) {
            return null;
        }

        [$incomplete, $total] = $gaps->count($model);
        $fields = implode(', ', array_map(fn (string $field) => SeoGaps::FIELDS[$field], $gaps->fields()));

        return $incomplete === 0
            ? 'SEO fields ('.$fields.') filled in every published record'
            : $incomplete.' of '.$total.' published records with empty SEO fields ('.$fields.')';
    }

    /**
     * Twill runs the repository hooks in class_uses_recursive() order. The SEO
     * hooks are nested in HandleSeoMetadata, so they come after the traits the
     * same class lists, but not after those of a child class or another trait.
     */
    protected function seoHooksRunAfterTranslations(string $repository): bool
    {
        if (! class_exists($repository)) {
            return false;
        }

        $traits = array_values(class_uses_recursive($repository));
        $hooks = array_search(SeoMetadataFormHooks::class, $traits, true);
        $translations = array_search(HandleTranslations::class, $traits, true);

        return $translations === false || ($hooks !== false && $hooks > $translations);
    }

    /**
     * Twill's naming: App\Models\Page → App\Repositories\PageRepository, and
     * the same inside a capsule (...\Models\X → ...\Repositories\XRepository).
     */
    protected function repositoryOf(string $model): string
    {
        return Str::replaceLast('\\Models\\', '\\Repositories\\', $model).'Repository';
    }
}
