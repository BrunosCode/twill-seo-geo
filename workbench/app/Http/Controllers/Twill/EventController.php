<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\DatePicker;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

class EventController extends ModuleController
{
    use ListsSeoGaps;

    protected $moduleName = 'events';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make([
            Input::make()->name('description')->type('textarea')->translatable(),
            DatePicker::make()->name('starts_at')->label('Starts'),
            DatePicker::make()->name('ends_at')->label('Ends'),
            Input::make()->name('venue')->note('Leave empty for an online-only event'),
            Input::make()->name('street'),
            Input::make()->name('city'),
            Input::make()->name('country')->note('ISO 3166, e.g. IT'),
            Input::make()->name('online_url')->label('Online URL')->type('url'),
        ])->addFieldset(SeoFieldset::make($model));
    }
}
