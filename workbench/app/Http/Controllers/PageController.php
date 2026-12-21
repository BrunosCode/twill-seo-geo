<?php

namespace Workbench\App\Http\Controllers;

use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\SetsSeoMetadata;
use Illuminate\Contracts\View\View;
use Workbench\App\Models\Page;

/** The public page of the demo module, with its SEO tags in the head. */
class PageController
{
    use SetsSeoMetadata;

    public function show(string $locale, Page $page): View
    {
        app()->setLocale($locale);
        $this->setMetadata($page);

        return view('workbench::page', ['page' => $page]);
    }
}
