<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Options;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use Workbench\App\Models\Product;

class ProductController extends ModuleController
{
    use ListsSeoGaps;

    protected $moduleName = 'products';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make([
            Input::make()->name('description')->type('textarea')->translatable(),
            Input::make()->name('sku')->label('SKU'),
            Input::make()->name('brand'),
            Input::make()->name('price')->type('number'),
            Input::make()->name('currency')->note('ISO 4217, e.g. EUR'),
            Select::make()->name('availability')->options(Options::fromArray(Product::AVAILABILITY)),
        ])->addFieldset(SeoFieldset::make($model));
    }
}
