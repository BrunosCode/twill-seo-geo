<?php

namespace BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours;

use A17\Twill\Repositories\Behaviors\HandleTranslations;

/**
 * Saves and loads the SEO fields of a model's Twill form. The form names its
 * fields metadata[title], metadata[noindex]..., as twill-metadata does, so
 * forms written for twill-metadata keep working.
 *
 * It brings HandleTranslations along: Twill runs the repository hooks in the
 * order class_uses_recursive() lists the traits, and nested traits come after
 * the repository's own. So the SEO hooks run after HandleTranslations even
 * when the repository also lists it, in any order (Pint sorts traits
 * alphabetically).
 */
trait HandleSeoMetadata
{
    use HandleTranslations, SeoMetadataFormHooks;
}
