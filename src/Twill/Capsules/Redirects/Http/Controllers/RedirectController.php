<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;

class RedirectController extends ModuleController
{
    protected $moduleName = 'redirects';

    protected function setUpController(): void
    {
        $this->setTitleColumnKey('source');
        $this->setTitleColumnLabel('Source');
        $this->setSearchColumns(['source', 'destination']);
        $this->setModelName('Redirect');

        $this->disablePermalink();
        $this->disableSortable();
        $this->disableEditor();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return TableColumns::make([
            Text::make()->field('destination')->title('Destination')->sortable(),
            Text::make()->field('status')->title('Status')->sortable(),
            Text::make()->field('auto_prepend_locale')->title('Every locale')
                ->customRender(fn (Redirect $redirect) => $redirect->auto_prepend_locale ? 'Yes' : ''),
            Text::make()->field('redirectable_type')->title('Record')
                ->customRender(fn (Redirect $redirect) => $redirect->redirectable_type !== null
                    ? class_basename($redirect->redirectable_type).' #'.$redirect->redirectable_id
                    : ''),
        ]);
    }

    public function getCreateForm(): Form
    {
        return Form::make($this->fields());
    }

    public function getForm(TwillModelContract $model): Form
    {
        return Form::make($this->fields());
    }

    /** @return list<BaseFormField> */
    private function fields(): array
    {
        return [
            Input::make()->name('source')->label('Source')
                ->note('The old path, e.g. /old/page. Exact match; the query string is kept.'),
            Input::make()->name('destination')->label('Destination')
                ->note('A path, e.g. /new/page, or an absolute URL.'),
            Select::make()->name('status')->label('Status')->default(301)
                ->options(Options::make(collect(Redirect::STATUSES)->map(fn (string $label, int $status) => Option::make($status, $label))->values()->all())),
            Checkbox::make()->name('auto_prepend_locale')->label('In every locale: /{locale}/source → /{locale}/destination'),
        ];
    }
}
