<?php

namespace BrunosCode\TwillSeoGeo\Meta\Models;

use A17\Twill\Models\Model;

/**
 * @property string $locale
 * @property bool $active
 * @property string|null $title
 * @property string|null $description
 * @property string|null $og_title
 * @property string|null $og_description
 * @property string|null $canonical_url
 */
class MetadataTranslation extends Model
{
    protected $table = 'seo_metadata_translations';

    protected $baseModuleModel = Metadata::class;
}
