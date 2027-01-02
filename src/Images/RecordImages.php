<?php

namespace BrunosCode\TwillSeoGeo\Images;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Media;
use BrunosCode\LaravelSeoGeo\Images\ProvidesSeoImages;
use BrunosCode\LaravelSeoGeo\Images\RecordImages as BaseRecordImages;
use BrunosCode\LaravelSeoGeo\Images\SeoImage;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * The images of a record's page, in the current locale: its seoImages()
 * when it provides them, else its Twill medias and those of its blocks,
 * one per media and role (the first crop), without the social image.
 * $seoImageRoles on the model keeps only some roles of the model itself.
 */
class RecordImages extends BaseRecordImages
{
    /** Roles that aren't shown on the page. */
    public const SKIPPED_ROLES = ['og_image'];

    /** @return list<SeoImage> */
    public function of(Model $record): array
    {
        if ($record instanceof ProvidesSeoImages) {
            return parent::of($record);
        }

        // Read as a declared property: on an Eloquent model a missing one would be an attribute.
        $roles = property_exists($record, 'seoImageRoles') && is_array($record->seoImageRoles) ? $record->seoImageRoles : null;
        $images = $this->medias($record, $roles, null);

        if (method_exists($record, 'blocks')) {
            foreach ($record->getAttribute('blocks') ?? [] as $block) {
                if ($block instanceof Model) {
                    $images = [...$images, ...$this->medias($block, null, 'block '.$block->getAttribute('type'))];
                }
            }
        }

        // One entry per URL: a media in two roles is one image.
        return array_values(collect($images)->unique(fn (SeoImage $image) => $image->url)->all());
    }

    /**
     * @param  list<string>|null  $roles
     * @return list<SeoImage>
     */
    private function medias(Model $model, ?array $roles, ?string $prefix): array
    {
        if (! in_array(HasMedias::class, class_uses_recursive($model), true) || ! method_exists($model, 'image')) {
            return [];
        }

        $images = [];
        $seen = [];
        $translated = (bool) config('twill.media_library.translated_form_fields', false);

        foreach ($model->getAttribute('medias') ?? [] as $media) {
            if (! $media instanceof Media || ! ($pivot = $media->getRelation('pivot')) instanceof Model) {
                continue;
            }

            $role = (string) $pivot->getAttribute('role');
            $key = $media->getKey().'#'.$role;

            if (in_array($role, self::SKIPPED_ROLES, true) || ($roles !== null && ! in_array($role, $roles, true)) || isset($seen[$key])
                || ($translated && $pivot->getAttribute('locale') !== null && $pivot->getAttribute('locale') !== app()->getLocale())) {
                continue;
            }

            $seen[$key] = true;

            try {
                $url = $model->image($role, (string) $pivot->getAttribute('crop'), [], false, false, $media);
            } catch (Throwable) {
                continue;
            }

            if (is_string($url) && $url !== '') {
                $images[] = new SeoImage($url, (string) $media->getMetadata('altText', 'alt_text'), trim(($prefix ? $prefix.' ' : '').$role));
            }
        }

        return $images;
    }
}
