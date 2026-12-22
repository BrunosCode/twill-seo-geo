<?php

namespace Workbench\App\Http\Controllers;

use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\SetsSeoMetadata;
use Illuminate\Contracts\View\View;
use Workbench\App\Models\Event;
use Workbench\App\Models\Homepage;
use Workbench\App\Models\Post;
use Workbench\App\Models\Product;

/**
 * The home page: the singleton's SEO tags, plus an ItemList of the latest
 * records that the controller adds, as a page does with nodes its model
 * doesn't know (SeoContext::addStructuredData()).
 */
class HomeController
{
    use SetsSeoMetadata;

    public function show(string $locale): View
    {
        app()->setLocale($locale);
        $home = Homepage::query()->published()->firstOrFail();
        $this->setMetadata($home);

        $latest = collect([Post::class, Product::class, Event::class])
            ->flatMap(fn (string $model) => $model::query()->published()->latest()->take(3)->get())
            ->filter(fn ($record) => $record->publicUrl() !== null)
            ->values();

        if ($latest->isNotEmpty()) {
            app(SeoContext::class)->addStructuredData([
                '@type' => 'ItemList',
                'name' => 'Latest',
                'itemListElement' => $latest->map(fn ($record, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'url' => $record->publicUrl(),
                    'name' => $record->title,
                ])->all(),
            ]);
        }

        return view('workbench::page', ['page' => $home, 'links' => $latest]);
    }
}
