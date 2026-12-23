<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

/**
 * A model whose Markdown version (its URL plus ".md") has a body: the
 * package writes the title and the description, the model the rest.
 */
interface ProvidesMarkdown
{
    /**
     * The page's content in the current locale, as Markdown, without its
     * title. Markdown::fromHtml() converts the HTML of a WYSIWYG field.
     */
    public function toMarkdown(): string;
}
