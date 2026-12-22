<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

/**
 * A redirect from a path to a path or an absolute URL. Paths are compared
 * decoded and without the slashes around them, as Laravel's
 * Request::decodedPath() gives them: "old/page", "" for the home.
 *
 * With $prependLocale the source matches under every locale
 * ("{locale}/old/page") and the locale is prepended to the destination.
 */
final class RedirectRule
{
    public readonly string $source;

    public function __construct(
        string $source,
        public readonly string $destination,
        public readonly int $status = 301,
        public readonly bool $prependLocale = false,
    ) {
        $this->source = self::path($source);
    }

    /** The comparable path of a path or an absolute URL. */
    public static function path(string $pathOrUrl): string
    {
        $path = self::isAbsolute($pathOrUrl) ? (string) parse_url($pathOrUrl, PHP_URL_PATH) : $pathOrUrl;

        return trim(rawurldecode((string) strtok($path, '?#')), '/');
    }

    public static function isAbsolute(string $url): bool
    {
        return (bool) preg_match('#^https?://#i', $url);
    }

    /** A destination on another site: never part of a chain. */
    public function isExternal(): bool
    {
        if (! self::isAbsolute($this->destination)) {
            return false;
        }

        return parse_url($this->destination, PHP_URL_HOST) !== parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /** Where the rule matches: the source, under "{locale}/" with $prependLocale. */
    public function key(): string
    {
        return $this->prependLocale ? trim('{locale}/'.$this->source, '/') : $this->source;
    }

    /** The path the rule leads to, keyed as key(); null when external. */
    public function destinationKey(): ?string
    {
        if ($this->isExternal()) {
            return null;
        }

        $path = self::path($this->destination);

        return $this->prependLocale ? trim('{locale}/'.$path, '/') : $path;
    }

    /** The absolute URL to redirect to, with the locale the request matched. */
    public function targetUrl(?string $locale = null): string
    {
        if (self::isAbsolute($this->destination)) {
            return $this->destination;
        }

        $path = trim($this->destination, '/');

        return url('/'.trim(($locale !== null ? $locale.'/' : '').$path, '/'));
    }
}
