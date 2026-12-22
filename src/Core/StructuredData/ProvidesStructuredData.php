<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

/**
 * A model, or any object, with schema.org nodes of its own (a Product, an
 * Event, a FAQPage...), added to the page's graph next to the WebPage.
 */
interface ProvidesStructuredData
{
    /**
     * Nodes as arrays, without "@context": ['@type' => 'Product', ...].
     *
     * @return list<array<string, mixed>>
     */
    public function structuredData(): array;
}
