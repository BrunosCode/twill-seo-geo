<?php

namespace BrunosCode\TwillSeoGeo\Meta\Forms;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Fieldset;

/**
 * The SEO fields for a Twill 3 Form Builder form:
 *
 *     $form->addFieldset(SeoFieldset::make());
 *
 * Blade forms use the @seoGeoFields directive instead. Both name the fields
 * as twill-metadata does.
 */
class SeoFieldset
{
    public static function make(): Fieldset
    {
        return Fieldset::make()
            ->title('SEO')
            ->id('metadata')
            ->closed()
            ->fields([
                Input::make()
                    ->name('metadata[title]')
                    ->label('Meta Title')
                    ->note('Recommended length 40 - 60 characters')
                    ->translatable(),
                Input::make()
                    ->name('metadata[description]')
                    ->label('Meta Description')
                    ->note('Recommended length 80 - 120 characters')
                    ->type('textarea')
                    ->rows(2)
                    ->translatable(),
                Checkbox::make()
                    ->name('metadata[noindex]')
                    ->label('Tell search engines not to index this page (noindex tag).'),
                Checkbox::make()
                    ->name('metadata[nofollow]')
                    ->label('Tell search engines not to follow links on this page (nofollow tag).'),
                Input::make()
                    ->name('metadata[canonical_url]')
                    ->label('Canonical URL')
                    ->note('Only populate this field if the canonical url is different to the page url')
                    ->translatable(),
                Medias::make()
                    ->name('og_image')
                    ->label('Social Image')
                    ->fieldNote('Specify a custom image for social cards (recommended width 1200px)'),
                Input::make()
                    ->name('metadata[og_title]')
                    ->label('Social Title')
                    ->note('Defaults to the meta title if blank')
                    ->translatable(),
                Input::make()
                    ->name('metadata[og_description]')
                    ->label('Social Description')
                    ->note('Defaults to the meta description if blank')
                    ->type('textarea')
                    ->rows(2)
                    ->translatable(),
                Select::make()
                    ->name('metadata[card_type]')
                    ->label('Twitter Card Style')
                    ->placeholder('Select a style')
                    ->options(config('seo-geo.features.meta.card_type_options', [])),
                Select::make()
                    ->name('metadata[og_type]')
                    ->label('Opengraph Content Type')
                    ->placeholder('Select a type')
                    ->options(config('seo-geo.features.meta.og_type_options', [])),
            ]);
    }
}
