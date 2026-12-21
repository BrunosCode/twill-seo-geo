<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property bool $published
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ArticleTranslation> $translations
 */
class Article extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasTranslation;

    protected $table = 'articles';

    protected $fillable = ['published'];

    public $translationModel = ArticleTranslation::class;

    // Fixed, so the subclasses the tests declare share the translations.
    public $translationForeignKey = 'article_id';

    public $translatedAttributes = ['title', 'active'];

    public $mediasParams = [
        'cover' => ['default' => [['name' => 'default', 'ratio' => 16 / 9]]],
    ];

    /** /{locale}/articles/{slug of the title}, in the published locales of a published article. */
    public function sitemapUrls(): array
    {
        if (! $this->published) {
            return [];
        }

        return $this->translations
            ->filter(fn (ArticleTranslation $translation) => $translation->active && filled($translation->title))
            ->mapWithKeys(fn (ArticleTranslation $translation) => [$translation->locale => url("/{$translation->locale}/articles/".Str::slug($translation->title))])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}
