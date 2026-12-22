<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <x-seo-geo::head />
</head>
<body>
    <h1>{{ $page->title }}</h1>
    @if ($page->description)
        <p>{{ $page->description }}</p>
    @endif
    @isset($links)
        <ul>
            @foreach ($links as $link)
                <li><a href="{{ $link->publicUrl() }}">{{ $link->title }}</a></li>
            @endforeach
        </ul>
    @endisset
    @if ($page instanceof \Workbench\App\Models\Faq)
        <dl>
            @foreach ($page->questionsInLocale() as $question => $answer)
                <dt>{{ $question }}</dt>
                <dd>{{ $answer }}</dd>
            @endforeach
        </dl>
    @endif
</body>
</html>
