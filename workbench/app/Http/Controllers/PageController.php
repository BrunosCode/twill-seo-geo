<?php

namespace Workbench\App\Http\Controllers;

use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\SetsSeoMetadata;
use Illuminate\Contracts\View\View;
use Workbench\App\Models\Event;
use Workbench\App\Models\Faq;
use Workbench\App\Models\Page;
use Workbench\App\Models\Post;
use Workbench\App\Models\Product;

/** The public page of every demo module, with its SEO tags in the head. */
class PageController
{
    use SetsSeoMetadata;

    /** URL segment => model. */
    public const MODULES = [
        'pages' => Page::class,
        'posts' => Post::class,
        'products' => Product::class,
        'events' => Event::class,
        'faqs' => Faq::class,
    ];

    public function show(string $locale, string $module, int $id): View
    {
        app()->setLocale($locale);
        $record = (self::MODULES[$module])::query()->published()->findOrFail($id);
        $this->setMetadata($record);

        return view('workbench::page', ['page' => $record]);
    }
}
