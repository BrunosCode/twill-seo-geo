<?php

namespace BrunosCode\TwillSeoGeo\Core\Canonical;

use Illuminate\Http\Request;

/**
 * The default canonical of a page: its URL without query string, except the
 * pagination parameter when it is a page after the first, and the
 * parameters listed in seo-geo.features.canonical.query_parameters.
 *
 * Otherwise any parameter (tracking, ?_charset_=, an internal search) would
 * make a canonical of its own, a duplicate of the page. Paginated pages keep
 * their own canonical, as Google recommends, so the items they list stay
 * discoverable. A canonical the editors write in the SEO fields wins.
 *
 * @phpstan-type CanonicalConfig array{enabled?: bool, pagination_parameter?: string|null, query_parameters?: list<string>}
 */
class CanonicalUrl
{
    /**
     * @param  CanonicalConfig  $config
     */
    public function __construct(protected array $config = []) {}

    public function for(Request $request): string
    {
        // Switched off: the package leaves the URL as it is.
        if (! ($this->config['enabled'] ?? false)) {
            return $request->fullUrl();
        }

        $query = http_build_query($this->keptParameters($request), '', '&', PHP_QUERY_RFC3986);

        return $request->url().($query === '' ? '' : '?'.$query);
    }

    /**
     * In the order of the config, so the canonical doesn't depend on the
     * order of the request.
     *
     * @return array<string, string>
     */
    protected function keptParameters(Request $request): array
    {
        $kept = [];
        // null in the config switches pagination off: not the same as a missing key.
        $pagination = array_key_exists('pagination_parameter', $this->config) ? $this->config['pagination_parameter'] : 'page';

        if ($pagination !== null) {
            $page = filter_var($request->query($pagination), FILTER_VALIDATE_INT);

            if ($page !== false && $page > 1) {
                $kept[$pagination] = (string) $page;
            }
        }

        foreach ($this->config['query_parameters'] ?? [] as $name) {
            $value = $request->query($name);

            if (is_string($value) && $value !== '') {
                $kept[$name] = $value;
            }
        }

        return $kept;
    }
}
