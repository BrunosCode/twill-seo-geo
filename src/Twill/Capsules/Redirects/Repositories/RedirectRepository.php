<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;

class RedirectRepository extends ModuleRepository
{
    public function __construct(Redirect $model)
    {
        $this->model = $model;
    }

    // The bulk actions update with a query, without model events.

    public function afterUpdateBasic(TwillModelContract $object, array $fields): void
    {
        parent::afterUpdateBasic($object, $fields);
        DatabaseRedirectSource::forget();
    }

    public function afterDelete(TwillModelContract $object): void
    {
        parent::afterDelete($object);
        DatabaseRedirectSource::forget();
    }

    public function afterRestore(TwillModelContract $object): void
    {
        parent::afterRestore($object);
        DatabaseRedirectSource::forget();
    }
}
