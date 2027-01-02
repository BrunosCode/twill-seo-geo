{{-- The SEO settings section: the field names of twill-metadata's @metadataSettings, then the organization of the structured data. --}}
@formField('input', [
    'name' => 'site_title',
    'label' => 'Site title',
    'note' => 'Added after the page title when a page has no meta title',
    'textLimit' => '80',
    'translated' => true,
])

@formField('input', [
    'name' => 'default_description',
    'label' => 'Default description',
    'type' => 'textarea',
    'rows' => 2,
    'note' => 'For the pages without a meta description, such as the home',
    'textLimit' => '160',
    'translated' => true,
])

@formField('medias', [
    'name' => 'default_social_image',
    'label' => 'Default social image',
    'translated' => true,
])

@formField('input', [
    'name' => 'site_twitter',
    'label' => 'X (Twitter) handle',
    'note' => 'As @name',
    'textLimit' => '80',
    'translated' => true,
])

{{-- Who publishes the site (Organization in the structured data): empty fields use seo-geo.features.structured_data.organization. --}}
@formField('select', [
    'name' => 'organization_type',
    'label' => 'Organization type',
    'placeholder' => 'From the config',
    'options' => collect(config('seo-geo.features.structured_data.organization_types', []))->map(fn ($type) => ['value' => $type, 'label' => $type])->values()->all(),
])

@formField('input', [
    'name' => 'organization_name',
    'label' => 'Organization name',
    'note' => 'Empty: the site title',
])

@formField('input', [
    'name' => 'organization_legal_name',
    'label' => 'Organization legal name',
])

@formField('medias', [
    'name' => 'organization_logo',
    'label' => 'Organization logo',
    'note' => 'At least 112x112 px',
])

@formField('input', [
    'name' => 'organization_same_as',
    'label' => 'Organization profiles',
    'type' => 'textarea',
    'note' => 'One URL per line: LinkedIn, Instagram, Wikipedia...',
])

@formField('input', [
    'name' => 'organization_email',
    'label' => 'Organization email',
])

@formField('input', [
    'name' => 'organization_telephone',
    'label' => 'Organization telephone',
    'note' => 'With the country code: +39 02 1234567',
])

@formField('input', [
    'name' => 'organization_vat_id',
    'label' => 'Organization VAT ID',
])

@formField('input', [
    'name' => 'organization_street',
    'label' => 'Organization street address',
])

@formField('input', [
    'name' => 'organization_postal_code',
    'label' => 'Organization postal code',
])

@formField('input', [
    'name' => 'organization_city',
    'label' => 'Organization city',
])

@formField('input', [
    'name' => 'organization_region',
    'label' => 'Organization region',
])

@formField('input', [
    'name' => 'organization_country',
    'label' => 'Organization country',
    'note' => 'ISO 3166 code: IT',
])

@formField('input', [
    'name' => 'organization_opening_hours',
    'label' => 'Opening hours',
    'type' => 'textarea',
    'note' => 'For the LocalBusiness types, one per line: Mo-Fr 09:00-18:00',
])

{{-- The text of /llms.txt over its links: empty fields use seo-geo.features.llms. --}}
@if (app(\BrunosCode\LaravelSeoGeo\Status\FeatureRegistry::class)->isEnabled('llms'))
@formField('input', [
    'name' => 'llms_summary',
    'label' => 'llms.txt summary',
    'type' => 'textarea',
    'rows' => 2,
    'note' => 'One or two sentences: who you are and what the site offers',
])

@formField('input', [
    'name' => 'llms_details',
    'label' => 'llms.txt details',
    'type' => 'textarea',
    'rows' => 6,
    'note' => 'Optional, in Markdown: what an AI assistant should know before reading the pages',
])
@endif

{{-- The codes of the webmaster tools, printed in the head: empty fields use seo-geo.features.head.verification. --}}
@foreach (\BrunosCode\LaravelSeoGeo\Head\Verification::SERVICES as $seoGeoService => [$seoGeoMeta, $seoGeoLabel])
    @formField('input', [
        'name' => 'verification_'.$seoGeoService,
        'label' => $seoGeoLabel.' verification',
        'note' => 'The code, or the whole meta tag the tool shows ('.$seoGeoMeta.')',
    ])
@endforeach
