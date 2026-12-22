<?php

namespace BrunosCode\TwillSeoGeo\Redirects;

use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectProblems;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectSource;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use Illuminate\Support\Facades\Schema;

/** Redirects from the redirects table (SEO → Redirects), by middleware or nginx. */
class RedirectsFeature extends BaseFeature
{
    private const SHOWN = 5;

    public function label(): string
    {
        return 'Redirects';
    }

    public function checks(): array
    {
        $tableExists = Schema::hasTable('redirects') && Schema::hasColumns('redirects', ['source', 'destination', 'status', 'auto_prepend_locale', 'redirectable_type', 'redirectable_id']);
        $problems = new RedirectProblems($tableExists ? app(RedirectSource::class)->rules() : []);

        return [
            Check::that('The redirects table has the package columns', $tableExists, 'Run the migrations.'),
            new Check(
                config('seo-geo.features.redirects.middleware', true)
                    ? 'Laravel answers the redirects (middleware)'
                    : 'The middleware is off: nginx must answer the redirects',
                true,
                config('seo-geo.features.redirects.middleware', true)
                    ? null
                    : 'Include the output of php artisan seo-geo:redirects:nginx in the server block, at every deploy.',
            ),
            Check::that('No two redirects for the same source', $problems->duplicates() === [], $this->list($problems->duplicates(), 'Only the oldest one works: delete the others.')),
            Check::that('No loops', $problems->loops() === [], $this->list($problems->loops(), 'The browser gives up: change a destination.')),
            Check::that('No chains', $problems->chains() === [], $this->list($problems->chains(), 'Every hop costs a request and some ranking: point the first one to the last destination.')),
        ];
    }

    /** @param  list<string>  $items */
    private function list(array $items, string $fix): string
    {
        $shown = array_slice($items, 0, self::SHOWN);
        $more = count($items) > self::SHOWN ? ' and '.(count($items) - self::SHOWN).' more' : '';

        return $fix.' '.implode('; ', $shown).$more.'.';
    }
}
