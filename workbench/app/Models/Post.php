<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use Workbench\App\Models\Concerns\HasPublicPage;
use Workbench\App\Models\Translations\PostTranslation;

/**
 * Demo of an editorial type: a BlogPosting node next to the WebPage, with
 * the publication date (publish_start_date) and the breadcrumbs.
 */
class Post extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasPublicPage, HasTranslation;
    use HasSeoMetadata {
        seoData as metadataSeoData;
    }

    protected $fillable = ['published', 'title', 'description', 'publish_start_date'];

    protected $casts = ['publish_start_date' => 'datetime'];

    public $translatedAttributes = ['title', 'description', 'active'];

    public $translationModel = PostTranslation::class;

    /** The cover: in the image sitemap, with the alt text advice. */
    public $mediasParams = ['cover' => ['default' => [['name' => 'default', 'ratio' => 16 / 9]]]];

    public $structuredDataType = 'BlogPosting';

    public $metadataDefaultOgType = 'article';

    public $metadataFallbacks = ['description' => 'description'];

    public function seoData(): SeoData
    {
        return $this->metadataSeoData()->with(breadcrumbs: array_values(array_filter([
            ['name' => 'Home', 'url' => rtrim((string) config('app.url'), '/').'/'],
            ($url = $this->publicUrl()) !== null ? ['name' => (string) $this->title, 'url' => $url] : null,
        ])));
    }
}
