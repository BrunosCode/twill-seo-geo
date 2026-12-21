<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories;

use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;

class ArticleRepository extends ModuleRepository
{
    use HandleSeoMetadata;

    public function __construct(Article $model)
    {
        $this->model = $model;
    }
}
