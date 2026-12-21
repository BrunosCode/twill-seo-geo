{{-- The SEO settings section, with the field names of twill-metadata's @metadataSettings. --}}
@formField('input', [
    'name' => 'site_title',
    'label' => 'Site title',
    'note' => 'Added after the page title when a page has no meta title',
    'textLimit' => '80',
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
