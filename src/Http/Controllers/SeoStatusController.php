<?php

namespace BrunosCode\TwillSeoGeo\Http\Controllers;

use BrunosCode\TwillSeoGeo\Core\Status\StatusReport;
use Illuminate\Contracts\View\View;

class SeoStatusController
{
    public function __invoke(StatusReport $report): View
    {
        return view('twill-seo-geo::status.index', ['report' => $report]);
    }
}
