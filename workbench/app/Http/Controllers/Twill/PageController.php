<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Form;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

class PageController extends ModuleController
{
    use ListsSeoGaps;

    protected $moduleName = 'pages';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make()->addFieldset(SeoFieldset::make($model));
    }
}
