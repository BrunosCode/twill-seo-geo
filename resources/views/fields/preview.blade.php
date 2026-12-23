{{--
    The page as a search result and as a social card, per locale, and the
    advice on its SEO values, as saved (SeoPreview). $item: the record.
--}}
@php
    $seoGeoPreviews = isset($item) && $item instanceof \Illuminate\Database\Eloquent\Model
        ? app(\BrunosCode\TwillSeoGeo\Meta\SeoPreview::class)->for($item)
        : [];
    $seoGeoIcons = ['ok' => ['✓', '#2f855a'], 'warning' => ['⚠', '#c05621'], 'info' => ['ℹ', '#2b6cb0']];
    $seoGeoCut = fn (?string $text, int $length) => $text !== null ? \Illuminate\Support\Str::limit($text, $length, ' …') : '';
@endphp

<a17-inputframe label="Preview">
    @if ($seoGeoPreviews === [])
        <p class="f--note" data-seo-geo-preview="none">Save the page to see how search engines and social networks show it.</p>
    @else
        <p class="f--note" style="margin-bottom: 12px;">As saved: save the page to update the preview.</p>
        @foreach ($seoGeoPreviews as $preview)
            @php($host = $preview['url'] !== null ? parse_url($preview['url'], PHP_URL_HOST) : parse_url((string) config('app.url'), PHP_URL_HOST))
            <details @if ($loop->first) open @endif style="margin-bottom: 16px;" data-seo-geo-preview="{{ $preview['locale'] }}">
                <summary style="cursor: pointer; font-weight: 600; margin-bottom: 8px;">{{ strtoupper($preview['locale']) }}</summary>

                <div style="display: flex; flex-wrap: wrap; gap: 24px; align-items: flex-start;">
                    {{-- The search result. --}}
                    <div style="max-width: 600px; flex: 1 1 360px; font-family: arial, sans-serif;" data-seo-geo-serp>
                        <div style="font-size: 12px; color: #202124; margin-bottom: 2px;">
                            {{ $host }}@if ($preview['url'] !== null && ($path = trim((string) parse_url($preview['url'], PHP_URL_PATH), '/')) !== '') › {{ str_replace('/', ' › ', $path) }}@endif
                        </div>
                        <div style="font-size: 20px; line-height: 1.3; color: #1a0dab; margin-bottom: 3px;">{{ $seoGeoCut($preview['title'], 60) }}</div>
                        <div style="font-size: 14px; line-height: 1.58; color: #4d5156;">{{ $seoGeoCut($preview['description'], 160) }}</div>
                    </div>

                    {{-- The social card. --}}
                    <div style="width: 320px; border: 1px solid #dadde1; border-radius: 8px; overflow: hidden; font-family: Helvetica, Arial, sans-serif;" data-seo-geo-card>
                        @if ($preview['ogImage'])
                            <img src="{{ $preview['ogImage'] }}" alt="" style="display: block; width: 100%; aspect-ratio: 1.91 / 1; object-fit: cover; background: #f0f2f5;">
                        @else
                            <div style="aspect-ratio: 1.91 / 1; background: #f0f2f5; display: flex; align-items: center; justify-content: center; color: #8a8d91; font-size: 12px;">No image</div>
                        @endif
                        <div style="padding: 10px 12px; background: #f0f2f5;">
                            <div style="font-size: 12px; color: #65676b; text-transform: uppercase;">{{ $host }}</div>
                            <div style="font-size: 16px; font-weight: 600; color: #050505; line-height: 1.25;">{{ $seoGeoCut($preview['ogTitle'], 88) }}</div>
                            <div style="font-size: 14px; color: #65676b; line-height: 1.3;">{{ $seoGeoCut($preview['ogDescription'], 110) }}</div>
                        </div>
                    </div>
                </div>

                <ul style="list-style: none; margin: 12px 0 0; padding: 0; font-size: 13px;" data-seo-geo-advice>
                    @foreach ($preview['advice'] as $advice)
                        <li style="margin-bottom: 4px;" data-level="{{ $advice->level }}">
                            <span style="color: {{ $seoGeoIcons[$advice->level][1] }};">{{ $seoGeoIcons[$advice->level][0] }}</span>
                            {{ $advice->message }}
                        </li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    @endif
</a17-inputframe>
