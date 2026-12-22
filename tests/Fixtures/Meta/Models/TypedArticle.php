<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

/** Its records pick their page type in the SEO fields. */
class TypedArticle extends Article
{
    public $structuredDataTypes = ['WebPage', 'AboutPage', 'ContactPage'];
}
