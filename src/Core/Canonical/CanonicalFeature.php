<?php

namespace BrunosCode\TwillSeoGeo\Core\Canonical;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

/** The default canonical of every page: see CanonicalUrl. */
class CanonicalFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Canonical';
    }

    public function checks(): array
    {
        $parameters = $this->option('query_parameters', []);
        $pagination = array_key_exists('pagination_parameter', $this->config) ? $this->config['pagination_parameter'] : 'page';

        $kept = array_filter([$pagination ? "{$pagination} > 1" : null, ...$parameters]);

        // Not a check that can fail: it shows on the checklist what the canonical keeps.
        return [
            Check::that('Query parameters kept in the canonical: '.($kept === [] ? 'none' : implode(', ', $kept)), true),
        ];
    }
}
