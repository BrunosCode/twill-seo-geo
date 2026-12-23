<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

/** The Markdown version of a page, and the URL of the page itself. */
final class MarkdownPage
{
    public function __construct(
        public readonly string $content,
        public readonly string $url,
    ) {}
}
