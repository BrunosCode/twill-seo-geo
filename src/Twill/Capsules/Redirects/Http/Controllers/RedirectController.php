<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Forms\Fields\BaseFormField;
use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Radios;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use BrunosCode\TwillSeoGeo\Redirects\RedirectTargets;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories\RedirectRepository;
use BrunosCode\TwillSeoGeo\Twill\Concerns\EscapesListing;

class RedirectController extends ModuleController
{
    use EscapesListing;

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
        // A page, not a modal: SEO → 404 opens it with the source filled in.
        $this->enableSkipCreateModal();
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        return TableColumns::make([
            Text::make()->field('destination')->title('Destination')
                ->customRender(fn (Redirect $redirect) => e($redirect->destinationLabel())),
            Text::make()->field('status')->title('Status')->sortable(),
            Text::make()->field('auto_prepend_locale')->title('Every locale')
                ->customRender(fn (Redirect $redirect) => $redirect->auto_prepend_locale ? 'Yes' : ''),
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
        $type = RedirectRepository::DESTINATION_TYPE;
        $targets = app(RedirectTargets::class)->browserModules();
        $locales = collect((array) (config('translatable.locales') ?? [config('app.locale')]))
            ->map(fn ($locale) => Option::make((string) $locale, (string) $locale))->all();

        return [
            Input::make()->name('source')->label('Source')
                ->note('The old path, e.g. /old/page. Exact match; the query string is kept.'),
            Radios::make()->name($type)->label('Destination')->inline()->default($targets !== [] ? 'record' : 'path')
                ->options(Options::make([
                    Option::make('record', 'A record: follows its URL'),
                    Option::make('path', 'A fixed path or URL'),
                ])),
            Browser::make()->name(Redirect::TARGET_FIELD)->label('Record')
                ->modulesCustom($targets)->max(1)
                ->note('The redirect leads to the record\'s current URL; if the record has none, to the fallback below, else the page answers 404.')
                ->connectedTo($type, 'record'),
            Select::make()->name('locale')->label('Locale of the record\'s URL')
                ->placeholder('The locale the source starts with, else the default')
                ->options(Options::make($locales))
                ->connectedTo($type, 'record'),
            Input::make()->name(RedirectRepository::FALLBACK)->label('Fallback path or URL')
                ->note('Optional. Used when the record has no URL (deleted, unpublished, not in that locale).')
                ->connectedTo($type, 'record'),
            Input::make()->name('destination')->label('Path or URL')
                ->note('A path, e.g. /new/page, or an absolute URL.')
                ->connectedTo($type, 'path'),
            Select::make()->name('status')->label('Status')->default(301)
                ->options(Options::make(collect(Redirect::STATUSES)->map(fn (string $label, int $status) => Option::make($status, $label))->values()->all())),
            Checkbox::make()->name('auto_prepend_locale')
                ->label('In every locale: /{locale}/source → the destination in that locale'),
        ];
    }
}
