<?php

namespace Workbench\App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use Workbench\App\Models\Homepage;

class HomepageRepository extends ModuleRepository
{
    use HandleMedias, HandleSeoMetadata, HandleSitemap, HandleTranslations;

    public function __construct(Homepage $model)
    {
        $this->model = $model;
    }
}
