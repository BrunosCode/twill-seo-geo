<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

/**
 * A redirect from a path to a fixed path or URL, or to a record (linked):
 * then the destination is the record's URL at the time of the request.
 *
 * Paths are compared decoded and without the slashes around them, as
 * Laravel's Request::decodedPath() gives them: "old/page", "" for the home.
 *
 * With $prependLocale the source matches under every locale
 * ("{locale}/old/page") and the locale is prepended to the destination, or
 * picks the record's URL in that locale.
 */
final class RedirectRule
{
    public readonly string $source;

    public function __construct(
        string $source,
        public readonly string $destination = '',
        public readonly int $status = 301,
        public readonly bool $prependLocale = false,
        public readonly ?string $linkedType = null,
        public readonly int|string|null $linkedId = null,
        public readonly ?string $locale = null,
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

    public static function isOnThisSite(string $url): bool
    {
        return ! self::isAbsolute($url) || parse_url($url, PHP_URL_HOST) === parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    public function isLinked(): bool
    {
        return $this->linkedType !== null && $this->linkedId !== null;
    }

    /** The same rule with a fixed destination: a linked rule once its URL is known. */
    public function withDestination(string $destination): self
    {
        return new self($this->source, $destination, $this->status, $this->prependLocale);
    }

    /** Where the rule matches: the source, under "{locale}/" with $prependLocale. */
    public function key(): string
    {
        return $this->prependLocale ? trim('{locale}/'.$this->source, '/') : $this->source;
    }

    /** The path the rule leads to, keyed as key(); null when linked or on another site. */
    public function destinationKey(): ?string
    {
        if ($this->isLinked() || ! self::isOnThisSite($this->destination)) {
            return null;
        }

        $path = self::path($this->destination);

        return $this->prependLocale ? trim('{locale}/'.$path, '/') : $path;
    }

    /** The absolute URL of a fixed destination, with the locale the request matched. */
    public function targetUrl(?string $locale = null): string
    {
        if (self::isAbsolute($this->destination)) {
            return $this->destination;
        }

        $path = trim($this->destination, '/');

        return url('/'.trim(($locale !== null ? $locale.'/' : '').$path, '/'));
    }
}
