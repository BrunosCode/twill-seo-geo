<?php

namespace Workbench\App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use Workbench\App\Models\Faq;

class FaqRepository extends ModuleRepository
{
    use HandleJsonRepeaters, HandleMedias, HandleSeoMetadata, HandleSitemap, HandleTranslations;

    /** The questions are kept in the `questions` JSON column. */
    protected $jsonRepeaters = ['questions'];

    public function __construct(Faq $model)
    {
        $this->model = $model;
    }
}
