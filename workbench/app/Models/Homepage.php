<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;
use Workbench\App\Models\Translations\HomepageTranslation;

/**
 * Demo of a Twill singleton at /{locale}: a CollectionPage, whose list of
 * the latest records the controller adds (HomeController).
 */
class Homepage extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title', 'description'];

    public $translatedAttributes = ['title', 'description', 'active'];

    public $translationModel = HomepageTranslation::class;

    public $mediasParams = [];

    public $structuredDataType = 'CollectionPage';

    /** Its section of llms.txt. */
    public $llmsSection = 'Site';

    public $metadataDefaultOgType = 'website';

    public $metadataFallbacks = ['description' => 'description'];

    /** @return array<string, string> */
    public function sitemapUrls(): array
    {
        if (! $this->published) {
            return [];
        }

        return $this->translations
            ->filter(fn ($translation) => $translation->active)
            ->mapWithKeys(fn ($translation) => [$translation->locale => url("/{$translation->locale}")])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}
