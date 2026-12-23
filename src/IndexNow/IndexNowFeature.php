<?php

namespace BrunosCode\TwillSeoGeo\IndexNow;

use BrunosCode\TwillSeoGeo\Core\IndexNow\IndexNow;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** IndexNow: the changed sitemap URLs submitted to Bing, Yandex and the other engines that share it. */
class IndexNowFeature extends BaseFeature
{
    public const KEY_ROUTE = 'seo-geo.indexnow.key';

    public function label(): string
    {
        return 'IndexNow';
    }

    public function checks(): array
    {
        $indexNow = new IndexNow($this->config);
        $key = $indexNow->key();
        $last = Cache::get(IndexNow::LAST_SUBMISSION);

        return [
            Check::that('The sitemap is enabled (its changes are submitted)', app(FeatureRegistry::class)->isEnabled('sitemap'), 'Enable seo-geo.features.sitemap.'),
            Check::that(
                'The key is set',
                IndexNow::isValidKey($key),
                'Set seo-geo.features.indexnow.key to 8–128 letters, digits or dashes, e.g. the output of: php -r "echo bin2hex(random_bytes(16));"',
            ),
            Check::that('/{key}.txt is served by the package', $key !== null && $this->servesKey($key), 'Another route answers the key file, or the key is missing.'),
            new Check(
                'Submits from: '.implode(', ', $indexNow->environments()).(app()->environment($indexNow->environments()) ? ' (this one included)' : ' (not this one)'),
                true,
            ),
            is_array($last)
                ? Check::that(
                    "Last submission: {$last['urls']} URLs on {$last['at']}, HTTP {$last['status']}",
                    in_array($last['status'], [200, 202], true),
                    'IndexNow refused it: 403 key not valid, 422 URLs not of this host or key file not found, 429 too many requests, 0 no answer.',
                )
                : new Check('No submission yet', true),
        ];
    }

    protected function deducedLinks(): array
    {
        $key = (new IndexNow($this->config))->key();

        return $key !== null && $this->servesKey($key) ? ['Key file' => $this->publicUrl(self::KEY_ROUTE)] : [];
    }

    private function servesKey(string $key): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create("/{$key}.txt"));
        } catch (HttpException) {
            return false;
        }

        return $route->getName() === self::KEY_ROUTE;
    }
}
