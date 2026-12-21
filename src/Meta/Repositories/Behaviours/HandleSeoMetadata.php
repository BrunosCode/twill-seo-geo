<?php

namespace BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours;

/**
 * Saves and loads the SEO fields of a model's Twill form. The form names its
 * fields metadata[title], metadata[noindex]..., as twill-metadata does, so
 * forms written for twill-metadata keep working.
 *
 * Works with or without HandleTranslations, listed in any order: the hooks
 * live in a nested trait, and class_uses_recursive() lists nested traits after
 * the repository's own, so they run after getFormFieldsHandleTranslations
 * (which rebuilds the translated form fields and would drop the SEO ones).
 */
trait HandleSeoMetadata
{
    use SeoMetadataFormHooks;
}
