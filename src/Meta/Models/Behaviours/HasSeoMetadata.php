<?php

namespace BrunosCode\TwillSeoGeo\Meta\Models\Behaviours;

use A17\Twill\Models\Behaviors\HasMedias;
use BrunosCode\LaravelSeoGeo\Head\SeoData;
use BrunosCode\LaravelSeoGeo\Head\SiteDefaults;
use BrunosCode\LaravelSeoGeo\StructuredData\PageTypes;
use BrunosCode\LaravelSeoGeo\Support\PlainText;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Gives a Twill model its SEO fields: one metadata row per model, as with
 * twill-metadata, and the og_image media role for the social image.
 *
 * seoData() resolves the values as twill-metadata did, so the model can
 * implement ProvidesSeoData. The model's $metadataFallbacks property, merged
 * with seo-geo.features.meta.fallbacks, names the fallback of each field.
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

    /**
     * Empty fields fall back as in twill-metadata: the title to the fallback
     * column plus the site name, Open Graph to the meta fields, og_type and
     * card_type to metadataDefaultOgType and metadataDefaultCardType.
     */
    public function seoData(): SeoData
    {
        $metadata = $this->metadata;
        $metaTitle = $this->seoMetadataValue($metadata, 'title');
        $title = $metaTitle ?? $this->seoFallbackTitle();
        $description = $this->seoMetadataValue($metadata, 'description') ?? $this->seoFallbackValue('description');

        return new SeoData(
            title: $title,
            description: $description,
            canonicalUrl: $this->seoMetadataValue($metadata, 'canonical_url'),
            noindex: (bool) $metadata?->noindex,
            nofollow: (bool) $metadata?->nofollow,
            ogType: $this->seoMetadataValue($metadata, 'og_type') ?? $this->seoModelDefault('metadataDefaultOgType'),
            ogTitle: $this->seoMetadataValue($metadata, 'og_title') ?? $title,
            ogDescription: $this->seoMetadataValue($metadata, 'og_description') ?? $description,
            ogImage: $this->seoImage(),
            twitterCard: $this->seoMetadataValue($metadata, 'card_type') ?? $this->seoModelDefault('metadataDefaultCardType'),
            publishedAt: $this->seoPublishedAt(),
            modifiedAt: $this->seoModifiedAt(),
            schemaType: PageTypes::resolve($this, $this->seoMetadataValue($metadata, 'schema_type')),
            // The structured data name the page without the site name the
            // fallback title adds; an editor's meta title stays as written.
            name: $metaTitle ?? $this->seoFallbackValue('title'),
        );
    }

    /** When the page was published: Twill's publish_start_date, else the creation. Override for another column. */
    protected function seoPublishedAt(): ?DateTimeInterface
    {
        $date = $this->getAttribute('publish_start_date') ?? $this->getAttribute($this->getCreatedAtColumn());

        return $date instanceof DateTimeInterface ? $date : null;
    }

    /** When the page last changed: the update time. Override for another column. */
    protected function seoModifiedAt(): ?DateTimeInterface
    {
        $date = $this->getAttribute($this->getUpdatedAtColumn());

        return $date instanceof DateTimeInterface ? $date : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function seoMetadataFallbacks(): array
    {
        return array_merge(
            config('seo-geo.features.meta.fallbacks', []),
            // Optional on the model: read as Eloquent reads a missing attribute.
            $this->metadataFallbacks ?? [],
        );
    }

    /** A metadata field in the current locale, null when empty. */
    protected function seoMetadataValue(?Metadata $metadata, string $field): ?string
    {
        $value = $metadata?->{$field};

        return filled($value) ? (string) $value : null;
    }

    protected function seoFallbackValue(string $field): ?string
    {
        $column = $this->seoMetadataFallbacks()[$field] ?? null;

        if (! is_string($column) || $column === '') {
            return null;
        }

        // The column may hold the HTML of a wysiwyg field.
        $value = PlainText::from((string) $this->{$column});

        return $value === '' ? null : $value;
    }

    protected function seoFallbackTitle(): ?string
    {
        $title = $this->seoFallbackValue('title');
        $siteName = app(SiteDefaults::class)->siteName();

        if ($title === null || $siteName === null) {
            return $title;
        }

        return $title.config('seo-geo.features.head.title_separator', ' - ').$siteName;
    }

    protected function seoModelDefault(string $property): ?string
    {
        $value = $this->{$property} ?? null;

        return filled($value) && is_string($value) ? $value : null;
    }

    /**
     * The og_image, else the image named in the og_image fallback (role and
     * crop), else the model's first image, else the first image of its blocks.
     * Null leaves the site's default image.
     */
    protected function seoImage(): ?string
    {
        if (! in_array(HasMedias::class, class_uses_recursive(static::class), true)) {
            return null;
        }

        $fallback = $this->seoMetadataFallbacks()['og_image'] ?? null;
        $candidates = [['og_image', 'default']];

        if (is_array($fallback) && isset($fallback['role'], $fallback['crop'])) {
            $candidates[] = [$fallback['role'], $fallback['crop']];
        }

        foreach ($candidates as [$role, $crop]) {
            if ($this->hasImage($role, $crop)) {
                return $this->socialImage($role, $crop, [], true);
            }
        }

        $media = $this->medias()->first();

        if ($media !== null) {
            return $this->socialImage($media->pivot->getAttribute('role'), $media->pivot->getAttribute('crop'), [], true);
        }

        if (method_exists($this, 'blocks')) {
            $block = $this->blocks()->has('medias')->first();
            $media = $block?->medias()->first();

            if ($media !== null) {
                return $block->socialImage($media->pivot->getAttribute('role'), $media->pivot->getAttribute('crop'), [], true);
            }
        }

        return null;
    }
}
