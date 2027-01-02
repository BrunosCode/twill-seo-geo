# Twill SEO GEO

> SEO and GEO for Twill 3: SEO fields, head tags, sitemap, redirects, structured data, robots.txt and llms.txt, with an admin checklist of what each model implements.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/brunoscode/twill-seo-geo.svg?style=flat-square)](https://packagist.org/packages/brunoscode/twill-seo-geo)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/twill-seo-geo/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/BrunosCode/twill-seo-geo/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/twill-seo-geo/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/BrunosCode/twill-seo-geo/actions?query=workflow%3A%22Fix+PHP+code+style+issues%22+branch%3Amain)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/BrunosCode/twill-seo-geo/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/BrunosCode/twill-seo-geo/actions?query=workflow%3APHPStan+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/brunoscode/twill-seo-geo.svg?style=flat-square)](https://packagist.org/packages/brunoscode/twill-seo-geo)
[![License](https://img.shields.io/packagist/l/brunoscode/twill-seo-geo.svg?style=flat-square)](LICENSE.md)

> [!WARNING]
> The package is `0.x`: the API can change between minor versions. Read the [changelog](CHANGELOG.md) before you update.

In a Twill site the SEO work is spread out: a metadata package for the form fields, another for the sitemap, a redirects module copied from the last project, a `robots.txt` that staging shares with production. Nothing says which models are covered, so a new module goes live without a canonical or outside the sitemap and nobody notices.

This package keeps the parts together and reads them all from the same records. A model says which public URLs it has; the sitemap, hreflang, redirects, IndexNow and `llms.txt` follow from there. **SEO → Checklist** in the admin shows what each model still misses.

The public side (head tags, sitemap, redirects, `robots.txt`, `llms.txt`) is [laravel-seo-geo](https://github.com/BrunosCode/laravel-seo-geo), installed as a dependency. This package adds the Twill side: the form fields, the medias, the settings, the listings and the checklist page.

```
                      Twill record
          ┌────────────────┴────────────────┐
     seoData()                        sitemapUrls()
          │                                 │
  title, description,          sitemap.xml, hreflang,
  Open Graph, JSON-LD          301 when a URL changes,
                               llms.txt, IndexNow
```

![The models table of the SEO checklist](art/models.png)

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick Start](#quick-start)
- [SEO Checklist](#seo-checklist)
- [SEO Fields](#seo-fields)
- [Head Tags](#head-tags)
- [Canonical](#canonical)
- [hreflang](#hreflang)
- [Structured Data](#structured-data)
- [Images](#images)
- [Sitemap](#sitemap)
- [IndexNow](#indexnow)
- [Redirects](#redirects)
- [404 Log](#404-log)
- [llms.txt](#llmstxt)
- [robots.txt](#robotstxt)
- [Writing Your Own Feature](#writing-your-own-feature)
- [Laravel Boost](#laravel-boost)
- [Configuration](#configuration)
- [Testing](#testing)
- [Changelog](#changelog)
- [Credits](#credits)
- [Contributing](#contributing)
- [License](#license)

## Requirements

| Laravel | PHP | Twill |
|---------|-----|-------|
| 13.x | 8.3+ | 3.6+ |
| 12.x | 8.3+ | 3.5.3+ |

## Installation

> [!WARNING]
> The migrations take over tables your project may already have. `metadata` and `metadata_translations` of [twill-metadata](https://github.com/cwsdigital/twill-metadata) are renamed, and that package stops working: see [SEO Fields](#seo-fields). An existing `redirects` table gets new columns: see [Redirects](#redirects). Back them up first.

```bash
composer require brunoscode/twill-seo-geo
php artisan twill-seo-geo:install
php artisan migrate
```

The install command publishes `config/seo-geo.php` and the view of **SEO → Settings** (`resources/views/twill/settings/seo/metadata.blade.php`). The migrations run from the package, without publishing them.

Don't run `seo-geo:install`, the install command of `laravel-seo-geo`: its config and its migrations are for an app without Twill.

Fill the sitemap before the editors save (`php artisan seo-geo:sitemap:sync`, see [Quick Start](#quick-start)): a page saved for the first time counts as new, and switches off a redirect from its URL.

Then check `robots.txt`: delete `public/robots.txt`, which the web server would serve before the package's, and write the production one in `resources/robots/production.txt`. See [robots.txt](#robotstxt).

### Updating

Name both packages:

```bash
composer update brunoscode/twill-seo-geo brunoscode/laravel-seo-geo
```

`composer require` and `composer update brunoscode/twill-seo-geo` leave `laravel-seo-geo` at the version in your `composer.lock`, as long as it satisfies the constraint, and its fixes don't arrive.

For a new minor version (`0.3` to `0.4`), read the [CHANGELOG](CHANGELOG.md) and change the constraint with `composer require` first.

## Quick Start

Starting from a `pages` module with translations, slugs and medias. The model gets the SEO fields and says where its pages are:

```php
namespace App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\LaravelSeoGeo\Head\ProvidesSeoData;
use BrunosCode\LaravelSeoGeo\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;

class Page extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasSlug, HasTranslation;

    protected $fillable = ['published', 'title'];

    public $translatedAttributes = ['title', 'active'];

    public $slugAttributes = ['title'];

    public $mediasParams = [];

    public function sitemapUrls(): array
    {
        if (! $this->published || $this->metadata?->noindex) {
            return [];
        }

        return $this->translations->where('active', true)
            ->mapWithKeys(fn ($t) => [$t->locale => url("/{$t->locale}/pages/".$this->getSlug($t->locale))])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}
```

The repository saves the fields and keeps the sitemap in sync:

```php
namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\Page;
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;

class PageRepository extends ModuleRepository
{
    use HandleMedias, HandleSeoMetadata, HandleSitemap, HandleSlugs, HandleTranslations;

    public function __construct(Page $model)
    {
        $this->model = $model;
    }
}
```

The Twill controller adds the SEO accordion to the form:

```php
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

public function getForm(TwillModelContract $model): Form
{
    return parent::getForm($model)->addFieldset(SeoFieldset::make($model));
}
```

The front-end controller names the page, and the layout prints its tags:

```php
use BrunosCode\LaravelSeoGeo\Head\SeoContext;

app(SeoContext::class)->for($page);
```

```blade
<head>
    <x-seo-geo::head />
</head>
```

List the model in the config, then fill the sitemap with the records already there:

```php
// config/seo-geo.php
'models' => [
    App\Models\Page::class,
],
```

```bash
php artisan seo-geo:sitemap:sync
```

Open **SEO → Checklist**: it says what is still missing.

## SEO Checklist

The admin page **SEO → Checklist** (`/admin/seo/status`) runs the checks of every feature listed in `config/seo-geo.php`:

- **Features**: each feature, enabled or not, with its site-wide checks, what to fix when one fails, and links to its public files.
- **Models**: for each model in `seo-geo.models`, whether it implements each per-model feature (`Implemented`, `Partial`, `Missing`), which checks fail, and what it gives the feature (for structured data, its types: `WebPage + Product`).

```php
// config/seo-geo.php
'models' => [
    App\Models\Page::class,
    App\Models\Product::class,
],
```

![The features in the SEO checklist](art/checklist.png)

**Links to the files.** An enabled feature links its public files, to open them from the checklist:

| File | Link |
| --- | --- |
| `robots.txt`, `sitemap.xml` served by the package | found by the feature: `app.url` + the path of its route, so it points to the public site even when the admin is on another domain |
| a file the package doesn't serve (a static `public/robots.txt`, a route of the app, another host) | from the feature's `links` option |
| a found link that is wrong (`app.url` isn't the public URL) | replaced by the `links` entry with the same label |
| a found link to hide | the `links` entry with its label set to `null` |

```php
'robots' => [
    // ...
    'links' => ['robots.txt' => 'https://www.example.com/robots.txt'],
],
```

Every feature takes `links`, also the ones without files of their own.

The package adds its SEO entry last, in the `twill-navigation` config or with the `TwillNavigation` builder, whichever the app uses. Set `legacy-twill-navigation` to `false` to place the entries yourself: the page stays at the route `twill.seo.status.index` (your admin route prefix).

## SEO Fields

Title, description, noindex/nofollow, canonical, Open Graph and Twitter card for each model, edited in its Twill form. The tables are `seo_metadata` and `seo_metadata_translations`, with the columns and the field names of [twill-metadata](https://github.com/cwsdigital/twill-metadata) plus `schema_type`: an app moving from it keeps its data and its forms. The translated fields are Twill translations (`seo_metadata_translations`), active in the same languages as the model.

**Coming from twill-metadata.** The package migration renames twill-metadata's `metadata` and `metadata_translations` to `seo_metadata` and `seo_metadata_translations`, rows included, and adds `schema_type`; without them, it creates the tables empty. Rolling it back gives the tables their old names.

> **Risk: twill-metadata stops working after the migration.** It reads `metadata`, which no longer exists. Replace its traits with the package's and remove it (`composer remove cwsdigital/twill-metadata`) in the same deploy as the migration: running the two packages side by side is not supported. Take a backup of the two tables first.

```php
// The model
use A17\Twill\Models\Behaviors\HasMedias;
use BrunosCode\LaravelSeoGeo\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;

class Page extends Model implements ProvidesSeoData // for the head tags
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

### Records with Empty SEO Fields

To find the records an editor still has to fill, add `ListsSeoGaps` to the Twill controller of the model:

```php
use A17\Twill\Http\Controllers\Admin\ModuleController;
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\ListsSeoGaps;

class PageController extends ModuleController
{
    use ListsSeoGaps;
}
```

The listing gets:

| Part | What it shows |
| --- | --- |
| **SEO** column (optional, from the column toggle) | the empty fields of each record per locale (`it: title, description`), or `Complete` |
| **SEO incomplete** quick filter | the records with at least one empty field, with their count |

The fields are those of `seo-geo.features.meta.required`, `['title', 'description']` by default, among `title`, `description`, `og_title`, `og_description`, `canonical_url` and `og_image`; an empty list turns the column and the filter off. A field counts as empty when the editor didn't write it, even if a fallback fills the page (the title falls back to the record's title). A translated record is checked in the locales it is active in, any other record in `app.locale`.

A controller that defines `getIndexTableColumns()` or `quickFilters()` itself adds them there: `$columns->add($this->seoGapsColumn())`, `$filters->add($this->seoGapsQuickFilter())`.

The checklist shows, under the meta tags of each model in `seo-geo.models`, how many published records have empty fields, with or without the trait.

### HandleSeoMetadata and HandleTranslations

`HandleSeoMetadata` does not include `HandleTranslations`: the repository lists it, as it already does, only if the model is translatable. A model without translations works too: the SEO fields are translated in `seo_metadata_translations` either way.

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
    return parent::getForm($model)->addFieldset(SeoFieldset::make($model));
}
```

The model is optional: with it, a model with `$structuredDataTypes` gets the page type select (see [Structured data](#structured-data)). `@seoGeoFields` reads it from the form's `$item`.

The options of the Open Graph type and card type selects and the og_image crops are in `seo-geo.features.meta`. The checklist checks the tables and, for each model in `seo-geo.models`, the model and repository traits and the og_image role.

![The preview and the advice in the SEO accordion](art/seo-fields.png)

**Preview and advice.** The accordion opens with the page as saved, in each locale it is published in: as a search result (address, title, description, cut where search engines cut them) and as a social card (image, site, social title and description), then the advice:

| Advice | When |
| --- | --- |
| ⚠ title or description missing, short or long | outside `seo-geo.features.meta.lengths` (title 30–60, description 70–160 characters); the field notes show the same lengths |
| ⚠ no social image | neither the page nor SEO → Settings has one |
| ⚠ noindex | the page is left out of search engines, the sitemap and llms.txt |
| ⚠ same title or description as another page | another public page in the same locale shows the same value (up to 5 listed) |
| ℹ nofollow, canonical to another page, not public in a locale | as said |
| ✓ | lengths fine, social image set |

The values are those of `seoData()` with the fallbacks (title plus site name, site default image), so the preview matches the head. A new record shows the preview once saved. The preview doesn't follow the fields while typing: it is rendered by the server, as the sitemap browser below.

**Duplicates.** The sync of the sitemap keeps the title and description of each URL in `sitemap_items`, so finding pages that share them is one query: the advice of a record, and the checklist (`No two pages with the same title / description`, the most shared listed). Only public pages count. After installing, run `php artisan seo-geo:sitemap:sync` to fill them.

## Head Tags

`<x-seo-geo::head />` prints, in the layout's `<head>`, the title, description, canonical, robots, Open Graph and X (Twitter) tags of the page. The front-end controller tells it the page:

```php
use BrunosCode\TwillSeoGeo\Meta\Controllers\Behaviours\SetsSeoMetadata;

class PageController extends Controller
{
    use SetsSeoMetadata; // the same setMetadata() as twill-metadata's SetsMetadata

    public function show(Page $page)
    {
        $this->setMetadata($page); // or app(SeoContext::class)->for($page)

        return view('page', ['page' => $page]);
    }
}
```

Any object implementing `ProvidesSeoData` works; for a page without a model, `app(SeoContext::class)->set(new SeoData(title: ...))`.

**Fallbacks**, as in twill-metadata:

- Title: the meta title, else the model's `title` column, a separator (` - `) and the site name.
- Description: the meta description, else the column named by `fallbacks.description`, else the site's default description. Without any, no tag.
- Open Graph title and description: the meta ones. Type and card: the model's `metadataDefaultOgType` and `metadataDefaultCardType`, else `website` and no card.
- Image: the og_image, else the image of the `og_image` fallback (`['role' => ..., 'crop' => ...]`), else the model's first image, else the first image of its blocks, else the site's default image.
- Canonical: the field, else the URL of the page without query string (see [Canonical](#canonical)).

A model changes its fallbacks with a `$metadataFallbacks` property, merged with `seo-geo.features.meta.fallbacks`.

**Site name, default description, default image and X handle** come from the Twill settings section of twill-metadata, `seo.metadata` (`site_title`, `default_social_image`, `site_twitter`, plus `default_description`), so an app moving from twill-metadata keeps its settings. They are edited in **SEO → Settings**: the package registers the settings group (named by `seo-geo.features.head.settings_section`) when Twill settings are enabled and the app has its view. The install command publishes it; to publish it alone:

```bash
php artisan vendor:publish --tag=seo-geo-settings
```

It writes `resources/views/twill/settings/seo/metadata.blade.php` (`@seoGeoSettings`, with the `@twillBlock…` directives Twill needs). An app that registered the `seo` group itself, as twill-metadata asks, removes that registration: the group would also appear under Settings.

Without the section, or with a value left empty, they come from `seo-geo.features.head` (`site_name`, else `app.name`; `default_description`; `default_image`; `twitter_site`), a string or an array keyed by locale. `site_defaults` swaps the class that reads them.

The crops of `default_social_image` (those of `og_image_crops`) and `organization_logo` (free) are added to `twill.settings.crops`, without which Twill doesn't save the two images. To change them, define the role there: the app's own crops win.

The default description is for the pages without one, such as the home. Search engines see the same text on all of them, so the advice still asks for one.

**Inertia.** On a client-side visit the layout is not rendered again, so the tags must travel with the page. `app(SeoContext::class)->tags()` gives the same tags as data: see [Head Tags](https://github.com/BrunosCode/laravel-seo-geo#head-tags) of `laravel-seo-geo` for the setup with Inertia 3, 2 and 1.

**Differences from twill-metadata and SEOTools**, to check when comparing the `<head>` before and after the switch: `og:type` prints the value (`website`) instead of the label (`Website`); `og:url` is the canonical; `og:site_name`, `twitter:card` and `twitter:site` are printed when set.

**Verification codes.** The webmaster tools ask to prove the site is yours; the meta tag way needs no file nor DNS access. Paste the code, or the whole tag the tool shows, in SEO → Settings (else `seo-geo.features.head.verification`): the head of every page prints it.

| Service | Setting | Meta tag |
| --- | --- | --- |
| Google Search Console | Google Search Console verification (`google`) | `google-site-verification` |
| Bing Webmaster Tools | Bing Webmaster Tools verification (`bing`) | `msvalidate.01` |
| Yandex Webmaster | Yandex Webmaster verification (`yandex`) | `yandex-verification` |
| Facebook (Meta) | Facebook (Meta) domain verification (`facebook`) | `facebook-domain-verification` |
| Pinterest | Pinterest verification (`pinterest`) | `p:domain_verify` |

Keep the tag after the verification: the tools check it again. Bing can also import the site from Search Console, without a code.

The checklist checks that the site name and default image are set, which tools the site is verified for, links Google Search Console and Bing Webmaster Tools for the site, and checks that each model implements `ProvidesSeoData`. It cannot see the layout or the controllers.

## Canonical

Without a canonical in the SEO fields, a page's canonical (and `og:url`) is its URL on `APP_URL` without query string, so tracking parameters, `?_charset_=` or an internal search don't make duplicates of it. Two kinds of parameters stay:

- the pagination parameter, only for the pages after the first (`?page=2`): paginated pages keep their own canonical, as Google recommends;
- the parameters in `query_parameters`, when not empty, in the order of the config: for parameters that make a different page worth indexing. Never tracking parameters.

```php
'canonical' => [
    'enabled' => true,
    'class' => BrunosCode\LaravelSeoGeo\Canonical\CanonicalFeature::class,
    'pagination_parameter' => 'page', // null: pagination doesn't count
    'query_parameters' => ['country'],
    'hosts' => [], // the other hosts of the site, such as a domain per language
],
```

A page opened on another host, by IP or behind a proxy names the URL on `APP_URL`, except on the hosts listed in `hosts`.

Switched off, the canonical is the full URL of the request. The checklist shows which parameters it keeps.

## hreflang

The head links the page in the other locales, so search engines show each user the right language:

```html
<link rel="alternate" hreflang="en" href="https://www.example.com/en/hello">
<link rel="alternate" hreflang="it-IT" href="https://www.example.com/it/ciao">
<link rel="alternate" hreflang="x-default" href="https://www.example.com/en/hello">
```

The URLs come from `Linkable::sitemapUrls()` of the subject given to `setMetadata()` / `SeoContext::for()`: the locales where the page is visible. A controller without a model sets them itself, `new SeoData(alternates: ['en' => …, 'it' => …])`; a model can return them from `seoData()` to override its sitemap URLs.

| Page | Links |
| --- | --- |
| visible in two or more locales, indexable, canonical = its own URL in the current locale | one per locale, plus x-default |
| visible in one locale only | none: there is no alternate |
| `noindex` | none: it shouldn't be in the results at all |
| canonical pointing elsewhere (another URL, a page with query parameters that aren't kept) | none: the alternates would contradict it |
| not visible in the current locale (no URL for `app()->getLocale()`) | none |
| subject not `Linkable` and no `alternates` set | none |
| feature off (`enabled => false`) | none in the head; the sitemap keeps its alternates |

The same links, with the same codes and x-default, go in the sitemap (`xhtml:link`). The sitemap lists only the URLs in it: a locale an editor left out of the sitemap stays in the head.

```php
'hreflang' => [
    'codes' => ['it' => 'it-IT', 'zh_TW' => 'zh-Hant-TW'], // the others as they are, "_" → "-"
    'x_default' => null, // null: app.fallback_locale; a locale; false: none
],
```

x-default is left out when the page has no URL in its locale. The checklist checks that every locale of the site has a valid code and that x-default is one of them, and, per model, `Linkable` and `ProvidesSeoData`.

## Structured Data

`<x-seo-geo::head />` ends with one `<script type="application/ld+json">`: a schema.org graph whose nodes point to each other by `@id`. Search engines use it for rich results, AI engines to know who publishes what, and when.

| Node | `@id` | When | From |
| --- | --- | --- | --- |
| `Organization` (or its type) | `{app.url}/#organization` | the site has a name | the organization (below): name, else the site name; legal name, logo, contacts, VAT ID, address, opening hours, profiles |
| `WebSite` | `{app.url}/#website` | always | the site name; a `SearchAction` when `search_url` is set |
| `WebPage` (or the page's type) | `{canonical}#webpage` | always | the page name, description, image, locale (its hreflang code), `datePublished`, `dateModified`, `breadcrumb` |
| `Article`, `BlogPosting`, `NewsArticle` | `{canonical}#article` | the page's type is one of them; the page node stays `WebPage` | headline (the page name), image, dates (modified falls back to published), organization as author and publisher |
| `BreadcrumbList` | `{canonical}#breadcrumb` | the page sets `breadcrumbs` | name and URL of each step, home first |
| the page's own nodes | as they set them | the subject implements `ProvidesStructuredData`, or the controller calls `addStructuredData()` | `Product`, `Event`, `FAQPage` (`Schema::faq()`)... |

**The organization** is the same on every page, so it belongs to the site, not to a model. Its values come from **SEO → Settings**, field by field over `seo-geo.features.structured_data.organization`: the config is the developer's default, the settings let the editors change it without a deploy.

| Value | Setting | Config key | Notes |
| --- | --- | --- | --- |
| type | Organization type (select of `organization_types`) | `type` | `LocalBusiness` and its subtypes (`Store`, `Restaurant`...) for a place customers visit |
| name | Organization name | `name` | empty: the site name |
| legal name | Organization legal name | `legal_name` | |
| logo | Organization logo (media) | `logo` | URL or path, at least 112x112 px |
| profiles | Organization profiles, one URL per line | `same_as` | `sameAs` |
| email, telephone | Organization email, telephone | `email`, `telephone` | telephone with the country code |
| VAT ID | Organization VAT ID | `vat_id` | `vatID` |
| address | street, postal code, city, region, country | `address` (`street`, `postal_code`, `city`, `region`, `country`) | one value: a filled field in the settings replaces the whole config address |
| opening hours | Opening hours, one per line | `opening_hours` | `Mo-Fr 09:00-18:00`; only for the `LocalBusiness` types |

An app with its own `site_defaults` class implements `organization()` too. The fields are in `@seoGeoSettings`, so a published settings view shows them without changes.

The page's values come from `SeoData`:

| Value | `HasSeoMetadata` gives | Set by hand |
| --- | --- | --- |
| `schemaType` | the type the record picks in its SEO fields, else `$structuredDataType` of the model (`'Article'`, `'AboutPage'`...), else `WebPage` | `new SeoData(schemaType: 'ContactPage')` |
| `publishedAt` | `publish_start_date`, else `created_at` (override `seoPublishedAt()`) | `publishedAt:` |
| `modifiedAt` | `updated_at` (override `seoModifiedAt()`) | `modifiedAt:` |
| `breadcrumbs` | none | `breadcrumbs: [['name' => 'Home', 'url' => …], …]` |
| `name` (page name, article headline) | the meta title as the editor wrote it, else the fallback title without the site name | `name:`; null: the title |

```php
class Post extends Model implements Linkable, ProvidesSeoData, ProvidesStructuredData
{
    use HasSeoMetadata;

    public $structuredDataType = 'BlogPosting';
    public $metadataDefaultOgType = 'article';

    public function structuredData(): array
    {
        return [Schema::faq($this->faqs->pluck('answer', 'question')->all())];
    }
}
```

**Several types, or one per record.** A page has one type and any number of nodes of its own; how a model declares them:

| The model's pages are | Declare | Graph | Checklist |
| --- | --- | --- | --- |
| all of one type | `$structuredDataType = 'AboutPage'` | `AboutPage` | `AboutPage` |
| all editorial | `$structuredDataType = 'BlogPosting'` | `WebPage` + `BlogPosting` | `WebPage + BlogPosting` |
| of a type each record picks | `$structuredDataTypes = ['WebPage', 'AboutPage', 'ContactPage']` | the picked type, else the default | `WebPage \| AboutPage \| ContactPage` |
| a page plus other things (a product and its FAQs) | `ProvidesStructuredData` returning several nodes | the page type + each node | `WebPage + Product + FAQPage` |
| a page plus nodes from the controller (lists, related items) | `addStructuredData()` in the controller | the page type + the nodes | not seen |

The four can be combined. With `$structuredDataTypes`, the SEO fields get a **Page type** select (`SeoFieldset::make($model)`, `@seoGeoFields`) whose choice is kept in `seo_metadata.schema_type` (a nullable column). An empty choice, or a type no longer in the list, gives the default: `$structuredDataType`, else the first of the list. The types may include the editorial ones (`['BlogPosting', 'NewsArticle']`): the picked one gets its article node. The checklist checks the column when a model offers a choice.

**Publication dates.** On pages with `og:type` `article` the dates also go in `article:published_time` and `article:modified_time`. AI engines weigh fresh content: keep `updated_at` meaningful (a save that changes nothing still moves it).

The JSON is escaped for the `<script>` (`JSON_HEX_TAG`): a title can't close it. `enabled => false` removes the script; the Open Graph dates stay.

The checklist checks the organization's name and logo (settings or config) and the search URL, links the Rich Results Test and the Schema Markup Validator of the home page, and per model checks `ProvidesSeoData` and whether the model says what it is (`$structuredDataType` or `ProvidesStructuredData`, else `Partial`). Under it, the model's types: the page node (`WebPage`, or `$structuredDataType`; `WebPage + BlogPosting` for an editorial type), then the `@type`s of its own nodes, read from its first record ("its own nodes (none on its first record)" when it has none, or no record). Nodes a controller adds with `addStructuredData()` aren't seen. Validate a few real pages with the two tools: the package can't know if a `Product` misses its price.

FAQ rich results are shown by Google only for some authoritative sites; the `FAQPage` stays useful to AI engines.

## Images

The images of a page, for the image sitemap and the alt text advice:

| The model | Its images |
| --- | --- |
| uses Twill's `HasMedias` | every media attached to it and to its blocks, one per media and role (the first crop), without `og_image` (the social image isn't on the page); with `translated_form_fields`, those of the current locale |
| sets `$seoImageRoles = ['cover', 'gallery']` | only those roles of the model; its blocks still count |
| implements `ProvidesSeoImages` | what `seoImages()` returns: `new SeoImage($url, $alt)`, in the current locale |

```php
use BrunosCode\LaravelSeoGeo\Images\ProvidesSeoImages;
use BrunosCode\LaravelSeoGeo\Images\SeoImage;

class Product extends Model implements ProvidesSeoImages
{
    public function seoImages(): array
    {
        return $this->photos->map(fn ($photo) => new SeoImage($photo->url, $photo->caption))->all();
    }
}
```

**Alt text.** The alt text is the one Twill uses: the field's metadata, else the media's (media library). The SEO accordion warns of the page's images without one (`1 of 3 images without alt text (gallery)`), and the checklist lists the medias in use without one, anywhere in the site, `og_image` aside.

**Image sitemap.** The sync of the sitemap keeps the images of each URL in `sitemap_items.images`, and each `<url>` lists them (`<image:image><image:loc>`, up to 1,000, as Google reads). `sitemap => false` leaves them out. After installing, run `php artisan seo-geo:sitemap:sync` to fill them; an image changed without saving its record shows at the next sync.

The checklist checks the alt texts and the column, and per model `HasMedias` or `ProvidesSeoImages`, showing where its images come from.

## Sitemap

`/sitemap.xml` is an index of one sitemap per locale (`/sitemap-en.xml`...). Past `max_urls`, 10,000 by default, a locale gets a second one (`/sitemap-en.2.xml`). Each URL lists the same page in the other locales (`xhtml:link`, with the codes and x-default of [hreflang](#hreflang)) and its last modification.

The URLs come from the records: a model implements `Linkable` and its repository uses `HandleSitemap`.

```php
use BrunosCode\LaravelSeoGeo\Sitemap\Linkable;

class Page extends Model implements Linkable
{
    // The absolute URL of the page in each locale where it is visible: none
    // when unpublished, not published in a locale, or noindex.
    public function sitemapUrls(): array
    {
        if (! $this->published || $this->metadata?->noindex) {
            return [];
        }

        return $this->translations->where('active', true)
            ->mapWithKeys(fn ($t) => [$t->locale => route('page', ['locale' => $t->locale, 'slug' => $this->getSlug($t->locale)])])
            ->all();
    }

    public function sitemapLastModified(): ?DateTimeInterface
    {
        return $this->updated_at;
    }
}

use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;

class PageRepository extends ModuleRepository
{
    use HandleSitemap, HandleSlugs, HandleTranslations; // any order
}
```

The URLs are kept in the `sitemap_items` table: saving, publishing (also from the listing), duplicating, deleting or restoring a record updates its rows (see [How the Sitemap URLs Are Updated](#how-the-sitemap-urls-are-updated)). `HandleSitemap`, like `HandleSeoMetadata`, nests its hooks so they run after the repository's own traits, once slugs and translations are saved. A URL that depends on something the record doesn't see (a category renamed, a route changed) is updated by the command, to run at deploy or on a schedule:

```bash
php artisan seo-geo:sitemap:sync
```

It syncs every `Linkable` model in `seo-geo.models` and removes the rows of records deleted outside the repository. URLs built from the command use `APP_URL`: set it to the public URL.

**SEO → Sitemap** lists the URLs. Unpublishing one leaves it out of the sitemap; the choice survives a change of URL. The record's SEO accordion (`SeoFieldset`, `@seoGeoFields`) shows its URLs in a read-only Twill browser, filled by `HandleSitemap`: one item per locale, linked to the public page, marked when left out of the sitemap. It shows what was synced at the last save.

### How the Sitemap URLs Are Updated

Every change goes through one step, the **sync** of a record: its rows in `sitemap_items` become equal to its `sitemapUrls()`. What starts it:

| Event | Where | What happens to the record's rows |
| --- | --- | --- |
| Create, update (form save) | `HandleSitemap`, after Twill's `afterSave` | sync |
| Publish switch, bulk publish / unpublish (listing) | `afterUpdateBasic` | sync |
| Duplicate | `afterDuplicate` | sync of the copy |
| Delete, bulk delete, force delete | `afterDelete` | all deleted, no event |
| Restore, bulk restore | `afterRestore` | sync |
| `seo-geo:sitemap:sync` (deploy, schedule) | command | sync of every record of every `Linkable` model in `seo-geo.models`; rows of records no longer there (deleted outside the repository, soft-deleted) deleted |
| Editor unpublishes / publishes a URL in **SEO → Sitemap** | listing | only that row's `published`: out of / back in the sitemap, no sync |
| Record changed without its repository (query, import, `$model->save()`), or a change it doesn't see (category renamed, route changed) | — | nothing until the next sync of the record or the command |

The sync, for each locale:

```mermaid
flowchart TD
    A[Sync of a record] --> B{Linkable?}
    B -- no --> Z[Nothing]
    B -- yes --> C{Deleted or soft-deleted?}
    C -- yes --> D[URLs = none]
    C -- no --> E["URLs = sitemapUrls()<br/>(none if unpublished or noindex)"]
    D --> F
    E --> F{For each locale: row and URL}
    F -- "URL, no row" --> G["Create the row, published<br/>(in the sitemap)"]
    G --> G2["Fire SitemapUrlAdded, except from the command<br/>(a redirect from the URL stops)"]
    F -- "row, same URL" --> H[Update last_modified_at]
    F -- "row, different URL" --> I["Fire SitemapUrlChanged<br/>(old URL, new URL, wasIncluded)"]
    I --> R["301 from the old URL<br/>(see Redirects)"]
    R --> J["Update URL and last_modified_at<br/>published kept: an editor's choice survives"]
    F -- "row, no URL any more" --> K["Delete the row<br/>no event"]
```

`SitemapUrlChanged` (record, locale, old and new URL, `wasIncluded` = the row was in the sitemap) fires only for a URL that was public: the record had a row, so it was visible at its last sync. A page not visible before (unpublished, not published in that locale, new) fires nothing; so does a page that stops being visible, whose rows are deleted: when it comes back with another URL, there is no old URL to follow. The package listens to it to [redirect the old URL](#redirects).

`seo-geo.features.sitemap.source` swaps where the URLs come from (a class implementing `BrunosCode\LaravelSeoGeo\Sitemap\SitemapSource`). The checklist checks the table, the routes, a static `public/sitemap.xml`, and for each model `Linkable` and `HandleSitemap`.

## IndexNow

[IndexNow](https://www.indexnow.org) tells Bing, Yandex, Seznam, Naver and the other engines that share it which URLs changed, so they crawl them at once instead of at their next visit. Google doesn't use it: it reads the sitemap.

It is **off by default**, because it calls an external service. Turn it on in the `.env` of the site:

```dotenv
SEO_GEO_INDEXNOW=true
# php -r "echo bin2hex(random_bytes(16));"
SEO_GEO_INDEXNOW_KEY=
```

The key (8–128 letters, digits or dashes) proves the site is yours: the package serves it at `/{key}.txt`. It submits only where all three hold: enabled, a valid key, an environment of `environments` (by default `robots.indexable_environments`); elsewhere it collects nothing.

What is submitted, from the [sync of the sitemap](#how-the-sitemap-urls-are-updated):

| Change | Submitted |
| --- | --- |
| a URL enters the sitemap (record created, published, published in a locale) | the URL |
| a record is saved and its URL or last modification changes | the URL, and the old one when it changed; not when an editor left the URL out of the sitemap |
| a URL leaves the sitemap (unpublished, deleted, noindex) | the URL, so the engines see it is gone |
| an editor publishes or unpublishes a URL in SEO → Sitemap | the URL |
| `seo-geo:sitemap:sync` | every URL it adds, changes or removes |

The URLs of a request, a command or a queued job are submitted together when it ends, after the response: one request per host and per 10,000 URLs. With `queue_connection` (and `queue`) the submission goes to a worker instead. A failure is reported (`report()`) and doesn't touch the save.

```bash
php artisan seo-geo:indexnow https://www.example.com/en/about   # some URLs
php artisan seo-geo:indexnow --all                               # every URL of the sitemap, after going live
```

The checklist checks the sitemap, the key and its file, says where it submits from and shows the last answer (`202`: accepted; `403` key not valid; `422` URLs of another host, or key file not found; `429` too many requests), and links the key file.

## Redirects

Redirects from a path to a record or to a fixed path or URL, kept in the `redirects` table and edited in **SEO → Redirects**. The table is the one many Twill projects already have (`source`, `destination`, `status`, `auto_prepend_locale`): the migrations create it when missing, and otherwise only add `redirectable_type` / `redirectable_id` / `locale` and make `destination` nullable, so the redirects already there keep working. An app that has its own redirects module, model and middleware on that table removes them: the package's do the same job, and two modules on one table, or two middleware, are confusing.

**Destination: a record or a fixed path.** The form chooses one:

- **A record** (`redirectable_type` / `redirectable_id`, picked with a Twill browser): the redirect leads to the record's URL at the time of the request, from its `sitemapUrls()`, so it follows the record when its URL changes and nothing has to be updated. The locale of the URL is the redirect's `locale`, else the locale the source starts with (`/it/old` → the Italian URL), else `app.locale`; with **In every locale**, the locale of the request. When the record has no URL there (deleted, unpublished, not visible in that locale), the redirect answers 404, or uses the **Fallback path or URL** of the form when it has one (kept in `destination`); the checklist lists them. The browser offers the `Linkable` models of `seo-geo.models`; `targets` lists the modules when they have a route prefix or another label:

  ```php
  'targets' => [
      ['model' => App\Models\Page::class, 'route_prefix' => 'content', 'label' => 'Pages'],
  ],
  ```

- **A fixed path or URL** (`destination`): for what has no record, or when a model isn't `Linkable` and the project doesn't want to develop the link. It doesn't follow anything: if the page moves, the redirect has to be changed by hand (the checklist shows the resulting chains).

**Matching.** Exact path only, no patterns: `/old/page` matches `/old/page` and `/old/page/`, not `/old/page/more`. Paths are compared decoded and without the slashes around them, so `old/page` and `/old/page/` in the table are the same. The query string of the request is kept (appended to the destination's). Only GET and HEAD are redirected. With **In every locale** (`auto_prepend_locale`), `old` matches `/{locale}/old` for every locale of the site and leads to `/{locale}/destination`, or to the record's URL in that locale. With two redirects for the same source, the oldest wins.

**Who answers.** By default Laravel, with a global middleware that runs before the routing (so URLs no route answers any more are redirected too) and skips the Twill admin (`except`). The redirects are cached in the default cache store until one changes. To let nginx answer them instead, write them as nginx rules at deploy and include the file in the server block:

```bash
php artisan seo-geo:redirects:nginx --output=storage/app/seo-geo/redirects.conf
```

```nginx
location = "/old/page" { return 301 "/new/page$is_args$args"; }
```

Redirects to a record get the record's URL at the moment of the command: a URL changed after the deploy is still reached, through the redirect the change creates. The middleware can stay on (`middleware => true`): it answers what nginx doesn't, such as the redirects created after the deploy or what the command skips (paths with spaces, quotes, `$`, `;`, braces; records without a URL). Which one to use is the project's choice; nginx only sees the redirects that existed at the last deploy.

**When a URL changes.** When a public URL of a record changes, the package adds a 301 from the old URL to the record, keeps the other redirects short and the page reachable: see [How a URL Change Updates the Redirects](#how-a-url-change-updates-the-redirects). `on_url_change => false` turns this off.

The record's SEO accordion lists the redirects linked to it in a read-only Twill browser, each linked to its edit page.

**Checks.** The checklist checks the table, says who answers the redirects, and lists redirects to a record without a URL (404), duplicates (only the oldest works), loops (the browser gives up) and chains (each hop costs a request: point the first redirect to the last destination).

`seo-geo.features.redirects.source` swaps where the redirects come from (a class implementing `BrunosCode\LaravelSeoGeo\Redirects\RedirectSource`).

**Not covered:** patterns or regular expressions, redirects per domain or per country (the `country` column of some tables is ignored), 410 Gone, import and export of spreadsheets.

### How the Redirects Are Written

Every write ends by forgetting the cached redirects, so the middleware reads the table again at the next request.

| Event | Where | What happens to the redirect |
| --- | --- | --- |
| Create or save with **Destination: a record** | form, `RedirectRepository` | `redirectable_type` / `redirectable_id` from the browser, `locale` from the select (empty: none), `destination` emptied |
| Create or save with **Destination: a fixed path or URL** | form | `destination` saved; record and `locale` emptied |
| Switch from one kind to the other | form | as above: only the chosen destination stays |
| Source equal to the fixed destination | form validation | refused: the browser would loop |
| Record chosen but none picked, or path chosen but empty | form validation | refused |
| Publish switch, bulk publish / unpublish | listing (`afterUpdateBasic`) | `published`: unpublished redirects don't answer |
| Delete, bulk delete, restore | listing (`afterDelete`, `afterRestore`) | soft delete and back |
| A public URL of a record changes | `RedirectChangedUrl` | see [How a URL Change Updates the Redirects](#how-a-url-change-updates-the-redirects) |
| A page goes public at a URL with a redirect | `FreeAddedUrl` | the page wins: a redirect to a record is deleted, one to a fixed path is switched off. Not from `seo-geo:sitemap:sync`, which can't tell a new page from one already online; the checklist lists the redirects that hide a page |
| Record deleted, unpublished, or not visible in a locale any more | — | nothing: its redirects stay and answer 404 (listed by the checklist) until it comes back or they are changed |
| `$redirect->save()` / `delete()` in code | model events | as the form, without the validation |
| Query on the table (`Redirect::query()->update()`, import, SQL) | — | not seen: forget the cache with `DatabaseRedirectSource::forget()` |

### How a Request Is Redirected

```mermaid
flowchart TD
    A[Request] --> B{GET or HEAD?}
    B -- no --> N[Next: the app answers]
    B -- yes --> C{"Path in except?<br/>(the Twill admin)"}
    C -- yes --> N
    C -- no --> D["Published redirects<br/>(cache, else the table)"]
    D --> E{"A redirect whose source<br/>is the path?"}
    E -- yes --> L1[locale of the request: none]
    E -- no --> F{"Path = {locale}/rest, and a redirect<br/>'in every locale' whose source is rest?"}
    F -- no --> N
    F -- yes --> L2[locale of the request: that locale]
    L1 --> G
    L2 --> G{Destination}
    G -- fixed --> H["destination, under /{locale}/<br/>when in every locale;<br/>absolute URLs as they are"]
    G -- record --> I["Locale = locale of the request,<br/>else the redirect's locale,<br/>else the one the source starts with,<br/>else app.locale"]
    I --> J{"Record found, Linkable, with<br/>a URL in that locale?"}
    J -- yes --> K["The record's URL"]
    J -- no --> M{"destination<br/>filled?"}
    M -- yes --> H
    M -- no --> N2[Next: usually a 404]
    H --> Q
    K --> Q["Append the query string<br/>(? or &)"]
    Q --> R[Redirect with the redirect's status]
```

With two published redirects for the same source the oldest (lowest id) wins, in both lists.

### How a URL Change Updates the Redirects

The sitemap sync fires `SitemapUrlChanged` when a URL of a record that was public changes ([the sitemap flow](#how-the-sitemap-urls-are-updated)). For each locale whose URL changed:

```mermaid
flowchart TD
    A["SitemapUrlChanged<br/>(record, locale, old URL, new URL)"] --> B{"redirects enabled<br/>and on_url_change?"}
    B -- no --> Z[Nothing]
    B -- yes --> C{"Same path?<br/>(only the host changed)"}
    C -- yes --> Z
    C -- no --> D["Stop the redirects from the new path<br/>(they would hide the page, or loop)"]
    D --> T{"Another page is at the old URL?"}
    T -- yes --> Z2["No redirect: that page answers"]
    T -- no --> E["Fixed redirects to the old path<br/>→ linked to the record, in that locale<br/>(no chain)"]
    E --> F{"A redirect from the old path?"}
    F -- yes --> G["It leads to the record, in that locale:<br/>published, 301, destination emptied"]
    F -- no --> H["Create old path → record, in that locale:<br/>published, 301"]
```

| Before | After |
| --- | --- |
| no redirect from the old URL | `old → record (locale)` created |
| a redirect from the old URL (an editor's, or an older change) | it now leads to the record, published, 301 |
| fixed redirects leading to the old URL (`/campaign → old`), also written as an absolute URL on `APP_URL` | they lead to the record: no chain |
| redirects already leading to the record | nothing: they follow its new URL |
| a redirect from the new URL (the page goes back to an old title) | it would hide the page, or loop: deleted when it leads to a record, switched off when an editor gave it a fixed destination |
| another page already at the old URL (two records that swap their slugs) | no redirect: that page answers |
| redirects "in every locale" | left alone |

Not followed, so no redirect: a page that wasn't public (draft, unpublished, new, not visible in that locale), a page that stops being visible (its URL leaves the sitemap; if it comes back with another URL, there is no old URL to follow), and changes the repository doesn't see until the next sync (`seo-geo:sitemap:sync`).

### How the nginx Rules Are Written

`seo-geo:redirects:nginx` writes a `location` for each published redirect, in the order of the middleware (the first rule for a path wins):

| Redirect | Rule |
| --- | --- |
| fixed path | `location = "/old" { return 301 "/new$is_args$args"; }` |
| fixed path with a query string | `return 301 "/new?a=1";`: the request's query string is not added |
| absolute URL | `return 301 "https://other.site/page$is_args$args";` |
| to a record | its URL at the moment of the command, relative when on this site |
| to a record without a URL | skipped (warning), unless it has a fixed `destination` |
| in every locale | one `location` per locale: `/en/old`, `/it/old`, … |
| path with spaces, quotes, `$`, `;` or braces | skipped (warning): left to the middleware |

## 404 Log

The paths answered with a 404 are counted in the `not_found_urls` table and listed in **SEO → 404**, most hit first, with the last time and the last referer. **Redirect…** opens a new redirect with the path as source; once a published redirect answers the path, the path leaves the list. Paths that are noise are deleted from the list (they come back if they are hit again: add them to `ignore`).

A global, terminable middleware counts them after the response is sent, so the visitor doesn't wait for the query.

| Request | Counted? |
| --- | --- |
| GET or HEAD answered with a 404, by any route or by none | yes: one row per path (decoded, with a leading slash, trailing slash removed), `hits` + 1, `last_seen_at`, `last_referer` |
| other methods, other statuses (a redirect, a 410, a 500) | no |
| a path in `ignore` (bots probing for other software, files browsers ask for by themselves) or in the Twill admin | no |
| a path longer than 255 characters | no |
| a new path when the table has `max_rows` paths | no: the paths already there are still counted, so a bot scanning random URLs can't fill the table |
| a 404 nginx answers itself (a missing static file) | no: Laravel never sees it |

| Event | What happens to the 404s |
| --- | --- |
| A published redirect is saved (form, URL change, code) | the rows of its source are deleted; "in every locale": the rows of `/{locale}/source` for every locale |
| An unpublished redirect is saved | nothing: it doesn't answer |
| Rows deleted in the listing | gone until the path is hit again |
| Query on the redirects table | nothing: the rows stay until deleted |

The checklist flags the paths with at least `hits_to_check` hits. `log` swaps where they are counted (a class implementing `BrunosCode\LaravelSeoGeo\NotFound\NotFoundLog`).

**Security.** The paths and referers come from any visitor. Twill 3 listings render cells as HTML and escape the title only inside the edit link, so the package's listings escape their values themselves (`Twill\Concerns\EscapesListing`): an app that shows these tables in its own listings has to do the same.

## llms.txt

`/llms.txt` ([llmstxt.org](https://llmstxt.org)) is the map of the site for AI assistants: who you are, then the pages worth reading, as Markdown links. The package writes it from the sitemap, and serves every page of the sitemap in Markdown at its URL plus `.md`, so an assistant reads the content without the layout.

```markdown
# Demo

> Demo makes steel bottles in Milan.

## Pages

- [About us](https://www.example.com/en/about-us.md): Who we are.

## Products

- [Steel bottle](https://www.example.com/en/products/steel-bottle.md): A 750 ml bottle.
```

| Part | From |
| --- | --- |
| title | the site name |
| summary (`>`), details | **SEO → Settings** (llms.txt summary, llms.txt details, in Markdown), else `summary` / `details` of `seo-geo.features.llms` |
| sections | one per model, in the order of `seo-geo.models`: `$llmsSection` of the model, else its name in the plural (`Articles`); `$llmsSection = false` leaves it out; `'Optional'` goes last, the section [llmstxt.org](https://llmstxt.org) lets readers skip |
| links | the published URLs of the sitemap in one locale (`locale`, else `app.locale`): what is unpublished, noindex or left out of the sitemap isn't listed |
| link text, description | the page name and description of `seoData()` (as in the [structured data](#structured-data)) |
| link URL | the Markdown version; the page itself with `markdown_pages => false` |

The links are cached (`cache_store`) until a sitemap URL changes: saving, publishing, deleting or restoring a record, or publishing a URL in SEO → Sitemap. The summary is read at every request.

**The Markdown versions.** A global middleware answers `GET` and `HEAD` on a path ending with `.md` before the routing, so the app's routes don't need to know them:

| Request | Answer |
| --- | --- |
| `/en/about-us.md`, the page `/en/about-us` (or `/en/about-us/`) is a published sitemap URL | 200 `text/markdown`, `Link: <https://…/en/about-us>; rel="canonical"` so search engines index the page, not the copy |
| `/index.md` | the home page (`/`) |
| `/en.md` | the page `/en`, a home per locale |
| anything else ending with `.md` | the app's own answer (usually 404) |

```markdown
# About us

> Who we are.

(the body, from the model)

Source: <https://www.example.com/en/about-us>
```

The title is the page name, the quote its description. The body comes from the model, in the page's locale:

```php
use BrunosCode\LaravelSeoGeo\Llms\Markdown;
use BrunosCode\LaravelSeoGeo\Llms\ProvidesMarkdown;

class Page extends Model implements Linkable, ProvidesMarkdown, ProvidesSeoData
{
    public function toMarkdown(): string
    {
        // A WYSIWYG field: headings, paragraphs, bold, italic, links, lists, quotes.
        return Markdown::fromHtml($this->body);
    }
}
```

A model without `ProvidesMarkdown` gets the title and the description only. `Markdown::fromHtml()` keeps the text of the tags it doesn't know and drops scripts and styles; for Twill blocks, join the Markdown of each block (`$this->blocks`), and for richer HTML (tables, images) use a converter such as `league/html-to-markdown`.

The head of an indexable page links its Markdown version (`<link rel="alternate" type="text/markdown">`), only when the page is in the current locale at its own canonical URL, as hreflang does. `markdown_pages => false` turns off the versions, the middleware and the link.

The checklist checks the sitemap, the route, a static `public/llms.txt`, the summary and that the locale has pages, links llms.txt and a page in Markdown, and per model checks `Linkable` (listed) and `ProvidesMarkdown` (body, else `Partial`), showing the model's section. `source` swaps where the links and the Markdown come from (a class implementing `BrunosCode\LaravelSeoGeo\Llms\LlmsSource`).

## robots.txt

`/robots.txt` is served by the package:

- in the `indexable_environments` (default `production`), the content of `file` (default `resources/robots/production.txt`), or every crawler allowed without the file, plus the link to the sitemap (`sitemap`, unless the file has its own);
- everywhere else, `Disallow: /` for every crawler, so staging sites stay out of search results.

Outside the indexable environments every Laravel response also gets `X-Robots-Tag: noindex` (`noindex_header`): `Disallow` only stops crawling, and a staging URL linked from elsewhere could still be indexed. A header the app sets keeps its directives. Files the web server serves directly (`public/`) don't pass through Laravel: add the header in the web server's staging config if they matter.

Delete `public/robots.txt` if you have one: the web server serves it before Laravel. The checklist flags it.

**nginx.** Many Laravel vhosts have a `location = /robots.txt` block. Without the static file, nginx gets the right content from Laravel through `error_page` but keeps the **404** status, and crawlers ignore the rules. Add `try_files`:

```nginx
location = /robots.txt {
    access_log off;
    log_not_found off;
    try_files $uri /index.php?$query_string;
}
```

Where the site is indexable, the checklist asks the public URL for its status (`check_public_url`).

A `Sitemap:` line in the file needs the full URL: crawlers ignore `Sitemap: /sitemap.xml`, and the package doesn't add its link when the file has a line of its own.

### AI Crawlers

`ai_crawlers` decides which AI crawlers may read the site, in two kinds: **training** (they collect content to train models: GPTBot, ClaudeBot, Google-Extended, Applebot-Extended, CCBot, Meta-ExternalAgent, Bytespider) and **search** (they fetch pages to answer or cite them in AI search and assistants: OAI-SearchBot, ChatGPT-User, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User, DuckAssistBot). Closing the search ones keeps the site out of those answers: for GEO they usually stay open, while the training ones are a choice of the client.

| Policy of a crawler (`overrides`, else its kind) | robots.txt |
| --- | --- |
| `allow` (default) | nothing: it follows the rules for every crawler (`*`) of the file. A group of its own would make it ignore them, `Disallow: /admin` included |
| `disallow` | `User-agent: GPTBot` / `Disallow: /`, appended after the file under `# AI crawlers` |
| any, outside the indexable environments | nothing added: `Disallow: /` for every crawler already |

```php
'ai_crawlers' => [
    'training' => 'disallow',
    'search' => 'allow',
    'overrides' => ['CCBot' => 'allow'],
    'bots' => [/* crawler => kind, editable: new ones appear */],
],
```

The list in `bots` is dated (December 2026): crawlers are added and renamed, check the vendors' docs. `Google-Extended` and `Applebot-Extended` are only tokens: closing them doesn't touch Google Search or Applebot. The crawlers that fetch a page for a user (`*-User`) may not follow robots.txt, and none is forced to: it is a request, not an access control. The checklist lists the crawlers closed out, and flags the ones the project's file names too (two groups for one crawler are merged by some crawlers, not by others).

```php
'features' => [
    'robots' => [
        'enabled' => true,
        'class' => BrunosCode\LaravelSeoGeo\Robots\RobotsFeature::class,
        'indexable_environments' => ['production'],
        'file' => resource_path('robots/production.txt'),
        'sitemap' => true,
        'check_public_url' => true,
        'noindex_header' => true,
    ],
],
```

## Writing Your Own Feature

A feature is a class implementing `BrunosCode\LaravelSeoGeo\Status\Feature`, listed in `seo-geo.features`. Extend `BaseFeature` to get `key()`, `isEnabled()` and the options of its config entry:

```php
use BrunosCode\LaravelSeoGeo\Status\BaseFeature;
use BrunosCode\LaravelSeoGeo\Status\Check;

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

Override `appliesToModels()` and `modelChecks()` for a feature implemented per model: the checklist adds it as a column of the models table. `modelSummary()` returns a line shown under the coverage (null: none).

## Laravel Boost

The package ships a [Laravel Boost](https://github.com/laravel/boost) skill, `twill-seo-geo-development`. It tells an AI agent how to add a model to the SEO features, which traits must stay in the same class, and which commands to run after a change.

```bash
composer require laravel/boost --dev
php artisan boost:install
```

Select `brunoscode/twill-seo-geo` when the installer lists the packages. Boost finds the skills of direct dependencies only.

## Configuration

Everything is in `config/seo-geo.php`, with a comment on each option:

| Key | What it holds |
| --- | --- |
| `legacy-twill-navigation` | whether the package adds its own SEO entry to the Twill navigation |
| `locales` | the locales of the public site; empty: `translatable.locales` |
| `features` | an entry per feature: `enabled`, its `class`, and its options, described in the sections above |
| `models` | the models the checklist inspects and the sitemap command syncs |
| `table_models` | the classes of the SEO listings, to extend them |

`enabled => false` turns a feature off. All are on by default except [IndexNow](#indexnow), which calls an external service.

## Testing

```bash
composer test
```

[DEVELOPMENT.md](DEVELOPMENT.md) covers the workbench, a Twill admin with demo modules.

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for what has changed recently.

## Credits

- [BrunosCode](https://github.com/BrunosCode)
- [All Contributors](https://github.com/BrunosCode/twill-seo-geo/graphs/contributors)

## Contributing

Contributions are welcome! Please submit a pull request or open an issue to discuss what you would like to change.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
