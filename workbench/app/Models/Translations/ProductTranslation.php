<?php

namespace Workbench\App\Models\Translations;

use A17\Twill\Models\Model;
use Workbench\App\Models\Product;

class ProductTranslation extends Model
{
    protected $baseModuleModel = Product::class;
}
