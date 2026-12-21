<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories;

use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;

/** HandleSeoMetadata and HandleSitemap before HandleTranslations, as Pint sorts them. */
class ArticleRepository extends ModuleRepository
{
    use HandleSeoMetadata, HandleSitemap, HandleTranslations;

    public function __construct(Article $model)
    {
        $this->model = $model;
    }
}
