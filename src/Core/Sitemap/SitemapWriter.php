<?php

namespace BrunosCode\TwillSeoGeo\Core\Sitemap;

use DateTimeInterface;
use XMLWriter;

/** The XML of the sitemaps, as https://www.sitemaps.org/protocol.html. */
class SitemapWriter
{
    private const NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    private const XHTML_NS = 'http://www.w3.org/1999/xhtml';

    private const IMAGE_NS = 'http://www.google.com/schemas/sitemap-image/1.1';

    /**
     * @param  array<string, string>  $sitemaps  URL of each locale's sitemap, keyed by locale.
     */
    public function index(array $sitemaps): string
    {
        $xml = $this->start('sitemapindex');

        foreach ($sitemaps as $url) {
            $xml->startElement('sitemap');
            $xml->writeElement('loc', $url);
            $xml->endElement();
        }

        return $this->end($xml);
    }

    /**
     * @param  iterable<SitemapEntry>  $entries
     */
    public function urlset(iterable $entries): string
    {
        $xml = $this->start('urlset');
        $xml->writeAttribute('xmlns:xhtml', self::XHTML_NS);
        $xml->writeAttribute('xmlns:image', self::IMAGE_NS);

        foreach ($entries as $entry) {
            $xml->startElement('url');
            $xml->writeElement('loc', $entry->url);

            if ($entry->lastModified !== null) {
                $xml->writeElement('lastmod', $entry->lastModified->format(DateTimeInterface::ATOM));
            }

            foreach ($entry->alternates as $hreflang => $url) {
                $xml->startElement('xhtml:link');
                $xml->writeAttribute('rel', 'alternate');
                $xml->writeAttribute('hreflang', (string) $hreflang);
                $xml->writeAttribute('href', $url);
                $xml->endElement();
            }

            foreach ($entry->images as $image) {
                $xml->startElement('image:image');
                $xml->writeElement('image:loc', $image);
                $xml->endElement();
            }

            $xml->endElement();
        }

        return $this->end($xml);
    }

    private function start(string $root): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', self::NS);

        return $xml;
    }

    private function end(XMLWriter $xml): string
    {
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
