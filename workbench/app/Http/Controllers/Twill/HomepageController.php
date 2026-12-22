<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\SingletonModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

class HomepageController extends SingletonModuleController
{
    protected $moduleName = 'homepages';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make([
            Input::make()->name('description')->type('textarea')->translatable(),
        ])->addFieldset(SeoFieldset::make($model));
    }
}
