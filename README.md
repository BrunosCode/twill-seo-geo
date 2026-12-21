# Twill SEO GEO

SEO and GEO for Twill 3, in one package: the admin gets a checklist of which features are active and which models implement them.

> Work in progress. Available today: the SEO checklist, the SEO fields of Twill forms and `robots.txt`. Planned: rendering the head tags, canonical, sitemaps, structured data, hreflang, publication dates, llms.txt.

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

## SEO fields

Title, description, noindex/nofollow, canonical, Open Graph and Twitter card for each model, edited in its Twill form. The tables and the field names are those of [twill-metadata](https://github.com/cwsdigital/twill-metadata): an app moving from it keeps its data and its forms. The translated fields are Twill translations (`metadata_translations`), active in the same languages as the model.

The package migration creates `metadata` and `metadata_translations` only when they don't exist yet.

```php
// The model
use A17\Twill\Models\Behaviors\HasMedias;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;

class Page extends Model
{
    use HasMedias, HasSeoMetadata, HasTranslation;

    public $mediasParams = [/* ... */]; // HasSeoMetadata adds the og_image role

    public $metadataDefaultOgType = 'article'; // optional
}

// The repository
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;

class PageRepository extends ModuleRepository
{
    use HandleSeoMetadata, HandleTranslations; // HandleTranslations only if the model is translatable
}
```

### HandleSeoMetadata and HandleTranslations

`HandleSeoMetadata` does not include `HandleTranslations`: the repository lists it, as it already does, only if the model is translatable. A model without translations works too: the SEO fields are translated in `metadata_translations` either way.

The SEO form hook must run after Twill's `getFormFieldsHandleTranslations`, which rebuilds the translated form fields and would drop the SEO ones. Twill runs the hooks in `class_uses_recursive()` order, which lists nested traits after the class's own: the hook lives in a trait nested in `HandleSeoMetadata`, so it runs after a `HandleTranslations` listed in the same class, before or after `HandleSeoMetadata` (Pint sorts traits alphabetically).

It runs **before** `HandleTranslations`, and the translated SEO fields disappear from the form, when `HandleTranslations` comes from:

- a child class of the repository that uses `HandleSeoMetadata`;
- another trait, listed with `HandleSeoMetadata`, that includes it.

List `HandleTranslations` in the same class as `HandleSeoMetadata`. The checklist flags the other cases. Don't use `SeoMetadataFormHooks` directly: it is internal.

The form gets the fieldset with the Form Builder or, in a Blade form, with `@seoGeoFields`:

```php
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

public function getForm(TwillModelContract $model): Form
{
    return parent::getForm($model)->addFieldset(SeoFieldset::make());
}
```

The options of the Open Graph type and card type selects and the og_image crops are in `seo-geo.features.meta`. The checklist checks the tables and, for each model in `seo-geo.models`, the model and repository traits and the og_image role.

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
