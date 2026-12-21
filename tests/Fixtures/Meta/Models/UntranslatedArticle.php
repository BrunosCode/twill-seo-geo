<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;

/** A model without translations, with the SEO fields. */
class UntranslatedArticle extends Model
{
    use HasMedias, HasSeoMetadata;

    protected $table = 'articles';

    protected $fillable = ['published'];

    public $mediasParams = [];
}
