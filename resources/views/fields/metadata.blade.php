{{--
    The SEO fields for a Blade form: @seoGeoFields.
    Same field names as twill-metadata's @metadataFields. The select options
    come from config; the controller variables twill-metadata needed
    ($metadata_card_type_options, $metadata_og_type_options) still win when set.
--}}
@php
    $seoGeoAdvice = new \BrunosCode\TwillSeoGeo\Core\Head\SeoAdvice((array) config('seo-geo.features.meta.lengths', []));
    [$seoGeoTitleMin, $seoGeoTitleMax] = $seoGeoAdvice->range('title');
    [$seoGeoDescriptionMin, $seoGeoDescriptionMax] = $seoGeoAdvice->range('description');
@endphp

@include('twill-seo-geo::fields.preview')

@formField('input', [
    'name' => 'metadata[title]',
    'label' => 'Meta Title',
    'note' => "Recommended length {$seoGeoTitleMin} - {$seoGeoTitleMax} characters",
    'translated' => true,
])

@formField('input', [
    'name' => 'metadata[description]',
    'label' => 'Meta Description',
    'note' => "Recommended length {$seoGeoDescriptionMin} - {$seoGeoDescriptionMax} characters",
    'type' => 'textarea',
    'rows' => 2,
    'translated' => true,
])

<a17-inputframe>
    <details>
        <summary>
            <span class="f--note f--underlined">Advanced Settings</span> - <span class="f--small">Edit nofollow, noindex and canonical url</span>
        </summary>

        @formField('checkbox', [
            'name' => 'metadata[noindex]',
            'label' => 'Tell search engines not to index this page (noindex tag).',
        ])

        @formField('checkbox', [
            'name' => 'metadata[nofollow]',
            'label' => 'Tell search engines not to follow links on this page (nofollow tag).',
        ])

        @formField('input', [
            'name' => 'metadata[canonical_url]',
            'label' => 'Canonical URL',
            'note' => 'Only populate this field if the canonical url is different to the page url',
            'translated' => true,
        ])
    </details>
</a17-inputframe>

<a17-inputframe>
    <details>
        <summary>
            <span class="f--note f--underlined">Social Sharing Settings</span> - <span class="f--small">Customise how your content appears when shared on social media</span>
        </summary>

        @formField('medias', [
            'name' => 'og_image',
            'label' => 'Social Image',
            'fieldNote' => 'Specify a custom image for social cards (recommended width 1200px)',
        ])

        @formField('input', [
            'name' => 'metadata[og_title]',
            'label' => 'Social Title',
            'note' => 'Defaults to the meta title if blank',
            'translated' => true,
        ])

        @formField('input', [
            'name' => 'metadata[og_description]',
            'label' => 'Social Description',
            'type' => 'textarea',
            'rows' => 2,
            'note' => 'Defaults to the meta description if blank',
            'translated' => true,
        ])

        @formField('select', [
            'name' => 'metadata[card_type]',
            'label' => 'Twitter Card Style',
            'placeholder' => 'Select a style',
            'options' => $metadata_card_type_options ?? config('seo-geo.features.meta.card_type_options', []),
        ])

        @formField('select', [
            'name' => 'metadata[og_type]',
            'label' => 'Opengraph Content Type',
            'placeholder' => 'Select a type',
            'options' => $metadata_og_type_options ?? config('seo-geo.features.meta.og_type_options', []),
        ])

        @if (isset($item) && ($seoGeoPageTypes = \BrunosCode\TwillSeoGeo\Core\StructuredData\PageTypes::choices($item)) !== [])
            {{-- The page type, for a model whose records pick one. --}}
            @formField('select', [
                'name' => 'metadata[schema_type]',
                'label' => 'Page type (structured data)',
                'placeholder' => 'Default: '.\BrunosCode\TwillSeoGeo\Core\StructuredData\PageTypes::default($item),
                'options' => array_map(fn ($type) => ['value' => $type, 'label' => $type], $seoGeoPageTypes),
            ])
        @endif

        @if (app(\BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry::class)->isEnabled('sitemap'))
            {{-- The record's URLs, read only: they follow the record (HandleSitemap). --}}
            @formField('browser', [
                'moduleName' => 'sitemapItems',
                'routePrefix' => 'seo',
                'name' => \BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem::BROWSER_FIELD,
                'label' => 'Sitemap URLs',
                'max' => 100,
                'sortable' => false,
                'disabled' => true,
                'note' => 'Updated when the page is saved. Leave a URL out in SEO → Sitemap.',
            ])
        @endif

        @if (app(\BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry::class)->isEnabled('redirects'))
            {{-- The redirects to the record, created when its URL changed. --}}
            @formField('browser', [
                'moduleName' => 'redirects',
                'routePrefix' => 'seo',
                'name' => \BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect::BROWSER_FIELD,
                'label' => 'Redirects',
                'max' => 100,
                'sortable' => false,
                'disabled' => true,
                'note' => 'Old URLs of the page, redirected here. Edit them in SEO → Redirects.',
            ])
        @endif
    </details>
</a17-inputframe>
