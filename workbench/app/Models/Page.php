<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;
use Illuminate\Support\Str;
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

    /**
     * /{locale}/pages/{id}/{slug of the title}, in the published locales of
     * a published page: renaming it changes the URL, and the old one redirects.
     */
    public function sitemapUrls(): array
    {
        if (! $this->published) {
            return [];
        }

        return $this->translations
            ->filter(fn ($translation) => $translation->active)
            ->mapWithKeys(fn ($translation) => [$translation->locale => url("/{$translation->locale}/pages/{$this->id}/".Str::slug((string) $translation->title))])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}
