<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Repositories;

use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;

class NotFoundUrlRepository extends ModuleRepository
{
    public function __construct(NotFoundUrl $model)
    {
        $this->model = $model;
    }
}
