<div class="seo-geo-urls" data-seo-geo="urls">
    <p><strong>Sitemap</strong></p>
    @forelse ($sitemapItems as $item)
        <p data-locale="{{ $item->locale }}">
            {{ strtoupper($item->locale) }}:
            <a href="{{ $item->url }}" target="_blank" rel="noopener">{{ $item->url }}</a>
            @unless ($item->published)
                <em>(left out of the sitemap)</em>
            @endunless
        </p>
    @empty
        <p>Not in the sitemap: the page is not visible yet, or not saved.</p>
    @endforelse
    <p><a href="{{ $sitemapListUrl }}">All sitemap URLs</a></p>
</div>
