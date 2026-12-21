<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Model;

class ArticleTranslation extends Model
{
    protected $table = 'article_translations';

    protected $baseModuleModel = Article::class;
}
