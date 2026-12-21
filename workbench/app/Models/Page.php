<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use Workbench\App\Models\Translations\PageTranslation;

/** Demo module: a translatable page with the SEO fields. */
class Page extends Model implements ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title'];

    public $translatedAttributes = ['title', 'active'];

    public $translationModel = PageTranslation::class;

    public $mediasParams = [];

    public $metadataDefaultOgType = 'website';
}
