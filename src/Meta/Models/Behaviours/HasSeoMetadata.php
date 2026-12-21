<?php

namespace BrunosCode\TwillSeoGeo\Meta\Models\Behaviours;

use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Gives a Twill model its SEO fields: one metadata row per model, as with
 * twill-metadata, and the og_image media role for the social image.
 *
 * @property-read Metadata|null $metadata
 */
trait HasSeoMetadata
{
    public function metadata(): MorphOne
    {
        return $this->morphOne(Metadata::class, 'meta_describable');
    }

    /**
     * Adds the og_image role to the model's mediasParams: the same role and
     * crop names as twill-metadata, so the images already attached stay.
     * Only on models that declare $mediasParams: on any other Eloquent model
     * the assignment would become an attribute to save.
     */
    protected function initializeHasSeoMetadata(): void
    {
        if (! property_exists(static::class, 'mediasParams')) {
            return;
        }

        // A model that defines its own og_image crops keeps them.
        $this->mediasParams = array_merge(
            ['og_image' => config('seo-geo.features.meta.og_image_crops', [])],
            $this->mediasParams ?? [],
        );
    }
}
