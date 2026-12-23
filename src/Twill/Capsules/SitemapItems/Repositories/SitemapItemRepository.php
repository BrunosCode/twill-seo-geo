<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Llms\DatabaseLlmsSource;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

class SitemapItemRepository extends ModuleRepository
{
    public function __construct(SitemapItem $model)
    {
        $this->model = $model;
    }

    /** The publish switch and the bulk actions update by query, without model events. */
    public function afterUpdateBasic(TwillModelContract $object, array $fields): void
    {
        parent::afterUpdateBasic($object, $fields);
        DatabaseLlmsSource::forget();
    }

    public function afterDelete(TwillModelContract $object): void
    {
        parent::afterDelete($object);
        DatabaseLlmsSource::forget();
    }

    public function afterRestore(TwillModelContract $object): void
    {
        parent::afterRestore($object);
        DatabaseLlmsSource::forget();
    }
}
