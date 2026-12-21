<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Model;

/**
 * @property string $locale
 * @property bool $active
 * @property string|null $title
 */
class ArticleTranslation extends Model
{
    protected $table = 'article_translations';

    protected $baseModuleModel = Article::class;
}
