<?php

namespace Workbench\App\Http\Controllers\Twill;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Form;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Sitemap\Forms\UrlsFieldset;

class PageController extends ModuleController
{
    protected $moduleName = 'pages';

    protected function setUpController(): void
    {
        $this->disablePermalink();
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make()->addFieldset(SeoFieldset::make());
    }

    public function getSideFieldsets(TwillModelContract $model): Form
    {
        return parent::getSideFieldsets($model)->addFieldset(UrlsFieldset::make($model));
    }
}
