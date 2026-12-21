<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;

class Article extends Model implements ProvidesSeoData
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
}
