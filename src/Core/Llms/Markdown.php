<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * The Markdown of the package: the URL of a page's Markdown version, the
 * document of a page, and a converter for simple HTML.
 */
final class Markdown
{
    /** The page's URL plus ".md"; the home ("/") is "/index.md". */
    public static function urlFor(string $url): string
    {
        $parts = parse_url($url);
        $path = rtrim($parts['path'] ?? '', '/');
        $origin = isset($parts['host']) ? ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : '';

        return $origin.($path === '' ? '/index' : $path).'.md';
    }

    /** The page's path from the path of its Markdown version; null when it isn't one. */
    public static function pagePath(string $markdownPath): ?string
    {
        $path = '/'.ltrim($markdownPath, '/');

        if (! str_ends_with($path, '.md') || $path === '/.md') {
            return null;
        }

        return $path === '/index.md' ? '/' : substr($path, 0, -3);
    }

    /**
     * A page as Markdown: its name as title, its description as quote, its
     * body, its URL.
     */
    public static function document(string $name, ?string $description, ?string $body, string $url): string
    {
        $parts = ['# '.self::line($name)];

        if (filled($description)) {
            $parts[] = '> '.self::line((string) $description);
        }

        if (filled($body)) {
            $parts[] = trim((string) $body);
        }

        $parts[] = 'Source: <'.$url.'>';

        return implode("\n\n", $parts)."\n";
    }

    /**
     * Simple HTML (a WYSIWYG field) as Markdown: headings, paragraphs, line
     * breaks, bold, italic, links, lists, quotes. Other tags keep their text.
     */
    public static function fromHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);
        $markdown = $body !== null ? self::children($body) : '';

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $markdown));
    }

    /** One line: a value that goes in a heading or a quote. */
    public static function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private static function children(DOMNode $node, string $listPrefix = ''): string
    {
        $markdown = '';
        $index = 0;

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === 'li') {
                $index++;
            }

            $markdown .= self::node($child, $listPrefix, $index);
        }

        return $markdown;
    }

    private static function node(DOMNode $node, string $listPrefix, int $index): string
    {
        if ($node instanceof DOMText) {
            return (string) preg_replace('/\s+/', ' ', $node->textContent);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $inner = fn () => trim(self::children($node));

        return match ($node->tagName) {
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => "\n\n".str_repeat('#', (int) $node->tagName[1]).' '.$inner()."\n\n",
            'p', 'div' => "\n\n".$inner()."\n\n",
            'br' => "  \n",
            'strong', 'b' => ($text = $inner()) !== '' ? '**'.$text.'**' : '',
            'em', 'i' => ($text = $inner()) !== '' ? '*'.$text.'*' : '',
            'a' => self::link($node, $inner()),
            'ul' => "\n\n".rtrim(self::children($node, '-'))."\n\n",
            'ol' => "\n\n".rtrim(self::children($node, '1.'))."\n\n",
            'li' => ($listPrefix === '1.' ? $index.'.' : '-').' '.trim((string) preg_replace('/\s*\n\s*/', ' ', $inner()))."\n",
            'blockquote' => "\n\n".implode("\n", array_map(fn ($line) => '> '.$line, explode("\n", $inner())))."\n\n",
            'script', 'style' => '',
            default => self::children($node, $listPrefix),
        };
    }

    private static function link(DOMElement $node, string $text): string
    {
        $href = trim($node->getAttribute('href'));

        if ($href === '' || str_starts_with(strtolower($href), 'javascript:')) {
            return $text;
        }

        return '['.($text !== '' ? $text : $href).']('.str_replace(' ', '%20', $href).')';
    }
}
