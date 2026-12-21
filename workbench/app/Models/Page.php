<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;
use Workbench\App\Models\Translations\PageTranslation;

/** Demo module: a translatable page with the SEO fields. */
class Page extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title'];

    public $translatedAttributes = ['title', 'active'];

    public $translationModel = PageTranslation::class;

    public $mediasParams = [];

    public $metadataDefaultOgType = 'website';

    /** /{locale}/pages/{id}, in the published locales of a published page. */
    public function sitemapUrls(): array
    {
        if (! $this->published) {
            return [];
        }

        return $this->translations
            ->filter(fn ($translation) => $translation->active)
            ->mapWithKeys(fn ($translation) => [$translation->locale => url("/{$translation->locale}/pages/{$this->id}")])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}
