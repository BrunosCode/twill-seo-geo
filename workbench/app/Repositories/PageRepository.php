<?php

namespace Workbench\App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use Workbench\App\Models\Page;

class PageRepository extends ModuleRepository
{
    use HandleMedias, HandleSeoMetadata, HandleSitemap, HandleTranslations;

    public function __construct(Page $model)
    {
        $this->model = $model;
    }
}
