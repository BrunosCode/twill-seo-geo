<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Controllers;

use A17\Twill\Services\Listings\Filters\QuickFilters;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;

/** Stands for Twill's ModuleController: an empty listing that traits add to. */
class ListingStub
{
    public function __construct(protected ArticleRepository $repository) {}

    protected function getIndexTableColumns(): TableColumns
    {
        return TableColumns::make();
    }

    public function quickFilters(): QuickFilters
    {
        return QuickFilters::make();
    }
}
