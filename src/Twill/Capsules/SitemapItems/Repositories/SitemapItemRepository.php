<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Repositories;

use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

class SitemapItemRepository extends ModuleRepository
{
    public function __construct(SitemapItem $model)
    {
        $this->model = $model;
    }
}
