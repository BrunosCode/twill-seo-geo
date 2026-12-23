<?php

namespace BrunosCode\TwillSeoGeo\Core\IndexNow;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * IndexNow (https://www.indexnow.org): tells the search engines that share
 * it (Bing, Yandex, Seznam, Naver...) which URLs changed, so they crawl them
 * now. The key proves the site is ours: it is served at /{key}.txt.
 */
class IndexNow
{
    public const LAST_SUBMISSION = 'seo-geo.indexnow.last';

    /** The protocol's limit per request. */
    public const MAX_URLS = 10000;

    /** @param  array<string, mixed>  $config  seo-geo.features.indexnow */
    public function __construct(private readonly array $config = []) {}

    /** Whether this environment submits: the feature on, a valid key, an environment of `environments`. */
    public function submits(): bool
    {
        return (bool) ($this->config['enabled'] ?? false)
            && self::isValidKey($this->key())
            && app()->environment($this->environments());
    }

    public function key(): ?string
    {
        $key = $this->config['key'] ?? null;

        return is_string($key) && $key !== '' ? $key : null;
    }

    /** 8 to 128 characters: letters, digits and dashes, as the protocol asks. */
    public static function isValidKey(?string $key): bool
    {
        return $key !== null && preg_match('/^[a-zA-Z0-9-]{8,128}$/', $key) === 1;
    }

    /** @return list<string> */
    public function environments(): array
    {
        $environments = $this->config['environments'] ?? null;

        return array_values((array) ($environments ?? config('seo-geo.features.robots.indexable_environments', ['production'])));
    }

    /**
     * Submits the URLs, one request per host and per 10,000 URLs. Returns the
     * HTTP status of each request (0: no answer); the last one is kept for
     * the checklist.
     *
     * @param  iterable<string>  $urls
     * @return list<int>
     */
    public function submit(iterable $urls): array
    {
        $key = $this->key();

        if ($key === null) {
            return [];
        }

        $byHost = [];

        foreach ($urls as $url) {
            $host = parse_url($url, PHP_URL_HOST);

            if (is_string($host) && $host !== '') {
                $byHost[$host][$url] = true;
            }
        }

        $statuses = [];

        foreach ($byHost as $host => $hostUrls) {
            foreach (array_chunk(array_keys($hostUrls), self::MAX_URLS) as $chunk) {
                $status = $this->post($host, $key, $chunk);
                $statuses[] = $status;

                Cache::forever(self::LAST_SUBMISSION, ['at' => now()->toAtomString(), 'status' => $status, 'urls' => count($chunk)]);
            }
        }

        return $statuses;
    }

    /** @param  list<string>  $urls */
    private function post(string $host, string $key, array $urls): int
    {
        $scheme = parse_url($urls[0], PHP_URL_SCHEME) ?: 'https';

        try {
            return Http::timeout(10)
                ->acceptJson()
                ->post((string) ($this->config['endpoint'] ?? 'https://api.indexnow.org/indexnow'), [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => "{$scheme}://{$host}/{$key}.txt",
                    'urlList' => $urls,
                ])
                ->status();
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }
    }
}
