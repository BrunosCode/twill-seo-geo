<?php

namespace BrunosCode\TwillSeoGeo\Images;

use A17\Twill\Models\Behaviors\HasMedias;
use BrunosCode\TwillSeoGeo\Core\Images\ProvidesSeoImages;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;

/** The images of the pages: their alt text, and the image sitemap. */
class ImagesFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Images';
    }

    public function checks(): array
    {
        $missing = $this->mediasWithoutAlt();
        $sitemap = (bool) $this->option('sitemap', true);

        return [
            Check::that(
                'Every image in use has an alt text',
                $missing === [],
                count($missing).' without: '.implode(', ', array_slice($missing, 0, 3)).(count($missing) > 3 ? '…' : '').'. Add it in the media library: screen readers and search engines read it.',
            ),
            $sitemap
                ? Check::that(
                    'The sitemap lists the images of each page',
                    app(FeatureRegistry::class)->isEnabled('sitemap') && Schema::hasTable('sitemap_items') && Schema::hasColumn('sitemap_items', 'images'),
                    'Enable the sitemap, run the migrations, then php artisan seo-geo:sitemap:sync.',
                )
                : new Check('Image sitemap: off', true),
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
                'Model has Twill medias or implements ProvidesSeoImages',
                is_subclass_of($model, ProvidesSeoImages::class) || in_array(HasMedias::class, class_uses_recursive($model), true),
                'Use HasMedias, or implement '.ProvidesSeoImages::class.' on '.$model.'.',
            ),
        ];
    }

    public function modelSummary(string $model): ?string
    {
        if (is_subclass_of($model, ProvidesSeoImages::class)) {
            return 'From seoImages()';
        }

        if (! class_exists($model) || ! in_array(HasMedias::class, class_uses_recursive($model), true)) {
            return null;
        }

        $roles = (new ReflectionClass($model))->getDefaultProperties()['seoImageRoles'] ?? null;

        return is_array($roles) ? 'Roles: '.implode(', ', $roles) : 'Every role but og_image, and the blocks';
    }

    /**
     * The file names of the medias attached somewhere without an alt text,
     * neither on the media nor on the attachment.
     *
     * @return list<string>
     */
    protected function mediasWithoutAlt(): array
    {
        $medias = config('twill.medias_table', 'twill_medias');
        $mediables = config('twill.mediables_table', 'twill_mediables');

        if (! Schema::hasTable($medias) || ! Schema::hasTable($mediables)) {
            return [];
        }

        return DB::table($medias)
            ->join($mediables, "{$mediables}.media_id", '=', "{$medias}.id")
            ->whereNull("{$medias}.deleted_at")
            ->whereNull("{$mediables}.deleted_at")
            ->whereNotIn("{$mediables}.role", RecordImages::SKIPPED_ROLES)
            ->get(["{$medias}.filename", "{$medias}.alt_text", "{$mediables}.metadatas"])
            ->reject(fn ($row) => $this->filled($row->alt_text) || $this->filled(json_decode((string) $row->metadatas, true)['altText'] ?? null))
            ->pluck('filename')
            ->unique()
            ->values()
            ->all();
    }

    /** A value, or a value per locale, with some text. */
    private function filled(mixed $value): bool
    {
        if (is_string($value) && str_starts_with(trim($value), '{')) {
            $value = json_decode($value, true);
        }

        if (is_array($value)) {
            return collect($value)->contains(fn ($text) => is_string($text) && trim($text) !== '');
        }

        return is_string($value) && trim($value) !== '';
    }
}
