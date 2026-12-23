<?php

namespace BrunosCode\TwillSeoGeo\Meta\Models;

use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The SEO fields of a model, in the tables of twill-metadata with a seo_
 * prefix: the translated fields live in seo_metadata_translations, handled
 * like any Twill translation.
 *
 * @property bool $noindex
 * @property bool $nofollow
 * @property string|null $og_type
 * @property string|null $card_type
 * @property string|null $schema_type
 * @property-read Collection<int, MetadataTranslation> $translations
 */
class Metadata extends Model
{
    use HasTranslation;

    protected $table = 'seo_metadata';

    public $translationModel = MetadataTranslation::class;

    /** @var list<string> */
    public $translatedAttributes = [
        'title',
        'description',
        'og_title',
        'og_description',
        'canonical_url',
    ];

    /** The fields stored on the metadata row itself. */
    public const UNTRANSLATED = ['og_type', 'card_type', 'noindex', 'nofollow', 'schema_type'];

    protected $fillable = [
        'og_type',
        'card_type',
        'noindex',
        'nofollow',
        // The page type picked among the model's $structuredDataTypes.
        'schema_type',
    ];

    protected $casts = [
        'noindex' => 'boolean',
        'nofollow' => 'boolean',
    ];

    public function meta_describable(): MorphTo
    {
        return $this->morphTo();
    }
}
