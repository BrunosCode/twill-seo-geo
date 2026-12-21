<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Controllers;

use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\SetsSeoMetadata;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use Illuminate\Support\Facades\Blade;

class ArticleController
{
    use SetsSeoMetadata;

    public function show(Article $article): string
    {
        $this->setMetadata($article);

        return Blade::render('<x-seo-geo::head />');
    }
}
