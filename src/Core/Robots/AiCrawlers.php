<?php

namespace BrunosCode\TwillSeoGeo\Core\Robots;

/**
 * The AI crawlers of seo-geo.features.robots.ai_crawlers, in two kinds:
 * the ones collecting content to train models, and the ones fetching pages
 * to answer or cite them in AI search and assistants.
 *
 * An allowed crawler gets no group of its own: it follows the rules for
 * every crawler (*) of the project's file. A group of its own would make it
 * ignore those, /admin included. A disallowed crawler gets
 * "User-agent: X / Disallow: /".
 */
class AiCrawlers
{
    public const TRAINING = 'training';

    public const SEARCH = 'search';

    /** @param  array<string, mixed>  $config */
    public function __construct(private readonly array $config) {}

    /** @return list<string> The crawlers closed out of the site. */
    public function disallowed(): array
    {
        $disallowed = [];

        foreach ((array) ($this->config['bots'] ?? []) as $bot => $kind) {
            $policy = $this->config['overrides'][$bot] ?? $this->config[$kind] ?? 'allow';

            if ($policy === 'disallow') {
                $disallowed[] = (string) $bot;
            }
        }

        return $disallowed;
    }

    /** The groups to append to robots.txt; empty when every crawler is allowed. */
    public function rules(): string
    {
        $groups = array_map(fn (string $bot) => "User-agent: {$bot}\nDisallow: /\n", $this->disallowed());

        return $groups === [] ? '' : "# AI crawlers (seo-geo.features.robots.ai_crawlers)\n".implode("\n", $groups);
    }

    /**
     * The crawlers of the package the project's file names too: two groups
     * for one crawler are merged by some, not by others.
     *
     * @return list<string>
     */
    public function namedIn(string $robots): array
    {
        return array_values(array_filter(
            $this->disallowed(),
            fn (string $bot) => (bool) preg_match('/^\s*user-agent:\s*'.preg_quote($bot, '/').'\s*$/mi', $robots),
        ));
    }
}
