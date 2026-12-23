@if ($seo->title)
<title>{{ $seo->title }}</title>
@endif
@if ($seo->description)
<meta name="description" content="{{ $seo->description }}">
@endif
<link rel="canonical" href="{{ $seo->canonicalUrl }}">
@foreach ($seo->alternates ?? [] as $hreflang => $url)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $url }}">
@endforeach
@if ($seo->markdownUrl)
<link rel="alternate" type="text/markdown" href="{{ $seo->markdownUrl }}">
@endif
@if ($seo->robots())
<meta name="robots" content="{{ $seo->robots() }}">
@endif
@if ($seo->ogTitle)
<meta property="og:title" content="{{ $seo->ogTitle }}">
@endif
@if ($seo->ogDescription)
<meta property="og:description" content="{{ $seo->ogDescription }}">
@endif
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:url" content="{{ $seo->canonicalUrl }}">
@if ($seo->ogImage)
<meta property="og:image" content="{{ $seo->ogImage }}">
@endif
@if ($siteName)
<meta property="og:site_name" content="{{ $siteName }}">
@endif
@if ($seo->ogType === 'article' && $seo->publishedAt)
<meta property="article:published_time" content="{{ $seo->publishedAt->format(DATE_ATOM) }}">
@endif
@if ($seo->ogType === 'article' && $seo->modifiedAt)
<meta property="article:modified_time" content="{{ $seo->modifiedAt->format(DATE_ATOM) }}">
@endif
@if ($seo->twitterCard)
<meta name="twitter:card" content="{{ $seo->twitterCard }}">
@endif
@if ($twitterSite)
<meta name="twitter:site" content="{{ $twitterSite }}">
@endif
@foreach ($verifications as $name => $code)
<meta name="{{ $name }}" content="{{ $code }}">
@endforeach
@if ($structuredData)
<script type="application/ld+json">
{!! $structuredData !!}
</script>
@endif
