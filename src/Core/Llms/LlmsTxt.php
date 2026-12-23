<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

/**
 * /llms.txt as llmstxt.org describes it: the site's name as title, its
 * summary as quote, details, then a section of links per kind of page. A
 * section named "Optional" holds what can be skipped, and comes last.
 */
final class LlmsTxt
{
    public const OPTIONAL = 'Optional';

    /**
     * @param  array<string, list<array{title: string, url: string, description?: string|null}>>  $sections  title => links
     */
    public static function render(string $name, ?string $summary, ?string $details, array $sections): string
    {
        $parts = ['# '.Markdown::line($name)];

        if (filled($summary)) {
            $parts[] = '> '.Markdown::line((string) $summary);
        }

        if (filled($details)) {
            $parts[] = trim((string) $details);
        }

        // "Optional" last: readers with little room skip it.
        if (isset($sections[self::OPTIONAL])) {
            $optional = $sections[self::OPTIONAL];
            unset($sections[self::OPTIONAL]);
            $sections[self::OPTIONAL] = $optional;
        }

        foreach ($sections as $title => $links) {
            if ($links === []) {
                continue;
            }

            $parts[] = '## '.Markdown::line($title)."\n\n".implode("\n", array_map(
                fn (array $link) => '- ['.str_replace(['[', ']'], ['\[', '\]'], Markdown::line($link['title'])).']('.$link['url'].')'
                    .(filled($link['description'] ?? null) ? ': '.Markdown::line((string) $link['description']) : ''),
                $links,
            ));
        }

        return implode("\n\n", $parts)."\n";
    }
}
