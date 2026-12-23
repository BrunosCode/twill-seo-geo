<?php

namespace BrunosCode\TwillSeoGeo\Core\Head;

/**
 * The meta tags that prove the site is ours to the webmaster tools: the
 * services, their tag names and labels, and the code from what an editor
 * pastes (the code, or the whole tag the tool shows).
 */
final class Verification
{
    /** service => [meta name, label] */
    public const SERVICES = [
        'google' => ['google-site-verification', 'Google Search Console'],
        'bing' => ['msvalidate.01', 'Bing Webmaster Tools'],
        'yandex' => ['yandex-verification', 'Yandex Webmaster'],
        'facebook' => ['facebook-domain-verification', 'Facebook (Meta) domain'],
        'pinterest' => ['p:domain_verify', 'Pinterest'],
    ];

    /** The code: the content of a pasted <meta> tag, else the value itself. */
    public static function code(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (preg_match('/content\s*=\s*["\']([^"\']*)["\']/i', $value, $match)) {
            $value = $match[1];
        }

        $value = trim($value);

        return $value !== '' && ! str_contains($value, '<') ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $codes  service => code
     * @return array<string, string> meta name => code, for the services known
     */
    public static function tags(array $codes): array
    {
        $tags = [];

        foreach (self::SERVICES as $service => [$name]) {
            if (($code = self::code($codes[$service] ?? null)) !== null) {
                $tags[$name] = $code;
            }
        }

        return $tags;
    }
}
