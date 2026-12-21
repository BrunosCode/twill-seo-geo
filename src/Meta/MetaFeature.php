<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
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
        $missingColumns = Schema::hasTable('metadata_translations')
            ? array_diff((new Metadata)->getTranslatedAttributes(), Schema::getColumnListing('metadata_translations'))
            : [];

        return [
            Check::that(
                'The metadata tables exist',
                Schema::hasTable('metadata') && Schema::hasTable('metadata_translations'),
                'Run the migrations.',
            ),
            Check::that(
                'metadata_translations has every translated field',
                $missingColumns === [],
                'Missing columns: '.implode(', ', $missingColumns).'.',
            ),
        ];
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
        ];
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
