<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Model;

/** A model without the SEO fields, and without a repository. */
class PlainArticle extends Model
{
    protected $table = 'articles';
}
