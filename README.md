# Twill SEO GEO

SEO and GEO for Twill 3, in one package: the admin gets a checklist of which features are active and which models implement them.

> Work in progress. Available today: the SEO checklist and `robots.txt`. Planned: meta and Open Graph fields, canonical, sitemaps, structured data, hreflang, publication dates, llms.txt.

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13
- Twill 3.x

## Installation

```bash
composer require brunoscode/twill-seo-geo
php artisan twill-seo-geo:install
```

The install command publishes `config/seo-geo.php`.

## SEO checklist

The admin page **SEO → Checklist** (`/admin/seo/status`) runs the checks of every feature listed in `config/seo-geo.php`:

- **Features**: each feature, enabled or not, with its site-wide checks and what to fix when one fails.
- **Models**: for each model in `seo-geo.models`, whether it implements each per-model feature (`Implemented`, `Partial`, `Missing`) and which checks fail.

```php
// config/seo-geo.php
'models' => [
    App\Models\Page::class,
    App\Models\Product::class,
],
```

Set `legacy-twill-navigation` to `false` if your app builds its navigation with `TwillNavigation`: the page stays at the route `twill.seo.status.index` (your admin route prefix).

## robots.txt

`/robots.txt` is served by the package:

- in the `indexable_environments` (default `production`), the content of `file` (default `resources/robots/production.txt`);
- everywhere else, `Disallow: /` for every crawler, so staging sites stay out of search results.

Delete `public/robots.txt` if you have one: the web server serves it before Laravel. The checklist flags it.

```php
'features' => [
    'robots' => [
        'enabled' => true,
        'class' => BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature::class,
        'indexable_environments' => ['production'],
        'file' => resource_path('robots/production.txt'),
    ],
],
```

## Writing your own feature

A feature is a class implementing `BrunosCode\TwillSeoGeo\Core\Status\Feature`, listed in `seo-geo.features`. Extend `BaseFeature` to get `key()`, `isEnabled()` and the options of its config entry:

```php
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;

class SearchPageFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Search page';
    }

    public function checks(): array
    {
        return [
            Check::that('The search page is noindex', $this->searchIsNoindex(), 'Add noindex to the search view.'),
        ];
    }
}
```

Override `appliesToModels()` and `modelChecks()` for a feature implemented per model: the checklist adds it as a column of the models table.

## Development

See [DEVELOPMENT.md](DEVELOPMENT.md).

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
