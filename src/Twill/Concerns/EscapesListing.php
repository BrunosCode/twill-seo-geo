<?php

namespace BrunosCode\TwillSeoGeo\Twill\Concerns;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumn;
use A17\Twill\Services\Listings\TableColumns;

/**
 * Twill 3 listings render every cell as HTML, and escape the title only
 * inside the edit link: not in modules without edit, not for trashed rows.
 * The package's listings show URLs that come from requests (404s) or
 * records, so the title is escaped here, link or not. The other text
 * columns escape their value with e() in customRender().
 *
 * @mixin ModuleController
 */
trait EscapesListing
{
    protected function getIndexTableColumns(): TableColumns
    {
        return parent::getIndexTableColumns()->map(function (TableColumn $column) {
            if (! $column instanceof Text || $column->getField() !== $this->titleColumnKey) {
                return $column;
            }

            return Text::make()
                ->field($this->titleColumnKey)
                ->title($this->titleColumnLabel)
                ->sortable()
                ->customRender(function (TwillModelContract $model) {
                    $value = e((string) data_get($model, $this->titleColumnKey));

                    if ((method_exists($model, 'trashed') && $model->trashed()) || ! $this->getIndexOption('edit', $model)) {
                        return $value;
                    }

                    return '<a href="'.e($this->getModuleRoute($model->getKey(), 'edit')).'" data-edit="true">'.$value.'</a>';
                });
        });
    }
}
