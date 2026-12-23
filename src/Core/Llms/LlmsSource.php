<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

/** Where /llms.txt and the Markdown versions of the pages come from. */
interface LlmsSource
{
    /** The content of /llms.txt. */
    public function llmsTxt(): string;

    /** The Markdown version of the page at a path ("/en/about"); null: none. */
    public function markdown(string $path): ?MarkdownPage;
}
