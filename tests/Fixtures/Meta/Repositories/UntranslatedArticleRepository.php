<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories;

use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\UntranslatedArticle;

class UntranslatedArticleRepository extends ModuleRepository
{
    use HandleSeoMetadata;

    public function __construct(UntranslatedArticle $model)
    {
        $this->model = $model;
    }
}
