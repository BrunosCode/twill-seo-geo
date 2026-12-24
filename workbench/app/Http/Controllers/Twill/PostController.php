<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\DatePicker;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Form;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

class PostController extends ModuleController
{
    use ListsSeoGaps;

    protected $moduleName = 'posts';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make([
            Input::make()->name('description')->label('Summary')->type('textarea')->translatable(),
            DatePicker::make()->name('publish_start_date')->label('Published on'),
            Medias::make()->name('cover')->label('Cover'),
        ])->addFieldset(SeoFieldset::make($model));
    }
}
