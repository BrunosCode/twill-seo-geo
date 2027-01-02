---
name: twill-seo-geo-development
description: Develop with brunoscode/twill-seo-geo in a Twill 3 app — add the SEO fields, head tags, sitemap, hreflang, structured data, image alt checks, redirects, 404 log, llms.txt, robots.txt or IndexNow to a model, or write a feature for the SEO checklist. Use when a Twill module has public pages, when a page misses its SEO tags or is not in the sitemap, or when moving from cwsdigital/twill-metadata.
---

# Twill SEO GEO — Development

Everything starts from two methods of the model: `seoData()` (title, description, Open Graph, JSON-LD) and `sitemapUrls()` (sitemap, hreflang, redirects on a URL change, `llms.txt`, IndexNow).

The options are in `config/seo-geo.php`, one entry per feature under `features`, commented. Read it before guessing a key.

The public side is `brunoscode/laravel-seo-geo` (`BrunosCode\LaravelSeoGeo\…`), a dependency; this package is the Twill side (`BrunosCode\TwillSeoGeo\…`). On a Twill model use the traits below, never `HasSeoMetadata` or `HasSitemap` of `laravel-seo-geo`, and don't run `seo-geo:install`.

## Add a model

1. **Model**: implement `ProvidesSeoData` and `Linkable`, use `HasSeoMetadata`.
2. **Repository**: use `HandleSeoMetadata` and `HandleSitemap`.
3. **Twill controller**: add `SeoFieldset::make($model)` to the form.
4. **Front-end controller**: pass the record to `SeoContext`.
5. **Config**: add the class to `seo-geo.models`.
6. Run `php artisan seo-geo:sitemap:sync` for the records already there.

```php
use BrunosCode\LaravelSeoGeo\Head\ProvidesSeoData;
use BrunosCode\LaravelSeoGeo\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;

class Page extends Model implements Linkable, ProvidesSeoData
{
    use HasMedias, HasSeoMetadata, HasSlug, HasTranslation;

    public $mediasParams = []; // must be declared: HasSeoMetadata adds the og_image role to it

    // Absolute URLs, keyed by locale, only where the page is visible.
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

```php
use BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours\HandleSeoMetadata;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;

class PageRepository extends ModuleRepository
{
    use HandleMedias, HandleSeoMetadata, HandleSitemap, HandleSlugs, HandleTranslations;
}
```

```php
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;

public function getForm(TwillModelContract $model): Form
{
    return parent::getForm($model)->addFieldset(SeoFieldset::make($model));
}
```

In a Blade form use `@seoGeoFields` instead of the fieldset.

```php
use BrunosCode\LaravelSeoGeo\Head\SeoContext;
use BrunosCode\LaravelSeoGeo\Head\SeoData;

app(SeoContext::class)->for($page);                          // a model
app(SeoContext::class)->set(new SeoData(title: 'Search', noindex: true)); // a page without a model
```

The layout prints the tags with `<x-seo-geo::head />` in the `<head>`. Remove the `<title>`, canonical and Open Graph tags it already had.

With Inertia the tags must follow the client-side visits: share `app(SeoContext::class)->tags()->toHtml('data-inertia')` as the `head` prop, print `<x-seo-geo::head inertia />` in the layout and set `serverHead: true` in `createInertiaApp()` (Inertia 3).

## Rules

- `HandleTranslations` goes in the **same class** as `HandleSeoMetadata`. In a child class, or inside another trait, the translated SEO fields disappear from the form. The order in the `use` list doesn't matter.
- Do not use `SeoMetadataFormHooks` or `SitemapHooks`: they are internal.
- `sitemapUrls()` must return the URL the front-end really answers, the same as the canonical. If they differ, the page loses hreflang and its Markdown link.
- Save through the repository. `$model->save()`, a query or an import does not touch the sitemap or the redirects: run `seo-geo:sitemap:sync` after them.
- Don't create a redirect by hand when a slug changes: the package adds the 301.
- `Redirect::query()->update()` doesn't clear the cached redirects: call `DatabaseRedirectSource::forget()`.
- Delete `public/robots.txt`, `public/sitemap.xml` and `public/llms.txt`: the web server would serve them before the package.
- Don't install it next to `cwsdigital/twill-metadata`. The migration renames its tables: swap the traits and remove it in the same deploy, after a backup.
- `robots.txt` and AI crawler rules are requests, not access control.

## Optional, per model

| Need | Add to the model |
| --- | --- |
| Fixed page type | `public $structuredDataType = 'BlogPosting';` |
| Page type picked per record | `public $structuredDataTypes = ['WebPage', 'AboutPage'];` |
| Own schema.org nodes (`Product`, `Event`, FAQ) | implement `ProvidesStructuredData`, return arrays without `@context`; `Schema::faq([$question => $answer])` for FAQs |
| Breadcrumbs | override `seoData()`: `parent` is a trait method, so alias it (below) |
| Fallback columns | `public $metadataFallbacks = ['description' => 'intro'];` |
| Default Open Graph type | `public $metadataDefaultOgType = 'article';` |
| Images that aren't Twill medias | implement `ProvidesSeoImages`, return `SeoImage[]` |
| Only some media roles count | `public $seoImageRoles = ['cover'];` |
| Body in the Markdown version | implement `ProvidesMarkdown`: `return Markdown::fromHtml($this->body);` |
| Section in llms.txt | `public $llmsSection = 'Guides';` (`false` leaves the model out) |

```php
use HasSeoMetadata {
    seoData as protected baseSeoData;
}

public function seoData(): SeoData
{
    return $this->baseSeoData()->with(breadcrumbs: [
        ['name' => 'Home', 'url' => url('/')],
        ['name' => $this->title, 'url' => url()->current()],
    ]);
}
```

In the Twill controller, `use ListsSeoGaps;` adds an SEO column and an "SEO incomplete" filter to the listing. A controller with its own `getIndexTableColumns()` or `quickFilters()` adds `$this->seoGapsColumn()` and `$this->seoGapsQuickFilter()` there.

## Commands

```bash
php artisan seo-geo:sitemap:sync                    # at deploy, or after changes outside the repository
php artisan seo-geo:redirects:nginx --output=FILE   # only if nginx answers the redirects
php artisan seo-geo:indexnow --all                  # submits to an external service: ask first
```

URLs built from a command use `APP_URL`.

## Write a feature

Extend `BaseFeature` and list it in `seo-geo.features`:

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
            Check::that('A search URL is set', filled($this->option('url')), 'Set the url option of the feature.'),
        ];
    }
}
```

```php
'search_page' => ['enabled' => true, 'class' => App\Seo\SearchPageFeature::class, 'url' => '/search'],
```

For a feature per model, return `true` from `appliesToModels()` and the checks from `modelChecks(string $model)`.

To replace where the data comes from, implement `SitemapSource`, `RedirectSource`, `LlmsSource`, `NotFoundLog` or `SiteDefaults` and set the class in the feature's `source`, `log` or `site_defaults` option.

## Verify

1. **SEO → Checklist** (`/admin/seo/status`): the model is `Implemented` for each feature you added.
2. The page source has one `<title>`, one canonical and the JSON-LD script.
3. The URL is in `/sitemap.xml` → `/sitemap-{locale}.xml`.

Outside `indexable_environments` (default `production`) `robots.txt` disallows everything and every response has `X-Robots-Tag: noindex`. That is expected on local and staging.
