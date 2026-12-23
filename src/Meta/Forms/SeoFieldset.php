<?php

namespace BrunosCode\TwillSeoGeo\Meta\Forms;

use A17\Twill\Services\Forms\BladePartial;
use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\Fieldset;
use BrunosCode\TwillSeoGeo\Core\Head\SeoAdvice;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Core\StructuredData\PageTypes;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

/**
 * The SEO fields for a Twill 3 Form Builder form:
 *
 *     $form->addFieldset(SeoFieldset::make($model));
 *
 * With the model, a model with $structuredDataTypes gets the select of
 * the page type.
 *
 * Blade forms use the @seoGeoFields directive instead. Both name the fields
 * as twill-metadata does.
 */
class SeoFieldset
{
    public static function make(?object $model = null): Fieldset
    {
        $advice = new SeoAdvice((array) config('seo-geo.features.meta.lengths', []));
        [$titleMin, $titleMax] = $advice->range('title');
        [$descriptionMin, $descriptionMax] = $advice->range('description');

        $fields = [
            // The page as a search result and a social card, and the advice, as saved.
            BladePartial::make()->view('twill-seo-geo::fields.preview'),
            Input::make()
                ->name('metadata[title]')
                ->label('Meta Title')
                ->note("Recommended length {$titleMin} - {$titleMax} characters")
                ->translatable(),
            Input::make()
                ->name('metadata[description]')
                ->label('Meta Description')
                ->note("Recommended length {$descriptionMin} - {$descriptionMax} characters")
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
        ];

        // The page type, for a model whose records pick one (PageTypes).
        if ($model !== null && ($types = PageTypes::choices($model)) !== []) {
            $fields[] = Select::make()
                ->name('metadata[schema_type]')
                ->label('Page type (structured data)')
                ->placeholder('Default: '.PageTypes::default($model))
                ->options(array_map(fn (string $type) => ['value' => $type, 'label' => $type], $types));
        }

        // The record's URLs, read only: they follow the record (HandleSitemap).
        if (app(FeatureRegistry::class)->isEnabled('sitemap')) {
            $fields[] = Browser::make()
                ->name(SitemapItem::BROWSER_FIELD)
                ->label('Sitemap URLs')
                ->modules([SitemapItem::class])
                ->routePrefix('seo')
                ->max(100)
                ->sortable(false)
                ->disabled()
                ->note('Updated when the page is saved. Leave a URL out in SEO → Sitemap.');
        }

        // The redirects to the record, created when its URL changed (HandleSitemap).
        if (app(FeatureRegistry::class)->isEnabled('redirects')) {
            $fields[] = Browser::make()
                ->name(Redirect::BROWSER_FIELD)
                ->label('Redirects')
                ->modules([Redirect::class])
                ->routePrefix('seo')
                ->max(100)
                ->sortable(false)
                ->disabled()
                ->note('Old URLs of the page, redirected here. Edit them in SEO → Redirects.');
        }

        return Fieldset::make()
            ->title('SEO')
            ->id('metadata')
            ->closed()
            ->fields($fields);
    }
}
