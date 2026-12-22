<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use Workbench\App\Models\Concerns\HasPublicPage;
use Workbench\App\Models\Translations\PageTranslation;

/** Demo module: a translatable page with the SEO fields, whose records pick their type (About, Contact...). */
class Page extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasPublicPage, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title'];

    public $translatedAttributes = ['title', 'active'];

    public $translationModel = PageTranslation::class;

    public $mediasParams = [];

    public $metadataDefaultOgType = 'website';

    /** The Page type select of the SEO fields; empty: WebPage. */
    public $structuredDataTypes = ['WebPage', 'AboutPage', 'ContactPage'];
}
