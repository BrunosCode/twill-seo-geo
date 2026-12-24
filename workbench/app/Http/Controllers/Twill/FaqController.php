<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\InlineRepeater;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

class FaqController extends ModuleController
{
    use ListsSeoGaps;

    protected $moduleName = 'faqs';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make([
            InlineRepeater::make()->name('questions')->label('Question')->titleField('question')->fields([
                Input::make()->name('question')->translatable(),
                Input::make()->name('answer')->type('textarea')->translatable(),
            ]),
        ])->addFieldset(SeoFieldset::make($model));
    }
}
