<?php

namespace BrunosCode\TwillSeoGeo\Meta\Repositories;

use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;

class MetadataRepository extends ModuleRepository
{
    use HandleTranslations;

    public function __construct(Metadata $model)
    {
        $this->model = $model;
    }
}
