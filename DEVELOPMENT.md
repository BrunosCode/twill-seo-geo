# Development Guide

## Requirements

- PHP 8.3+
- Composer
- Node.js (for the Twill asset build)

## Setup

```bash
composer install
# Build the workbench: SQLite DB, migrations, admin user, Twill assets
composer build
```

## Running the dev server

```bash
composer serve
```

The admin is at `http://localhost:8000/admin`, credentials `test@test.test` / `test@test.test`. The SEO checklist is at `/admin/seo/status`.

The workbench has demo modules (`workbench/app`) with the SEO fieldset, one per type of [structured data](README.md#structured-data):

| Module | Type | Shows |
| --- | --- | --- |
| **Home** (singleton, `/{locale}`) | `CollectionPage` (`$structuredDataType`, not editorial) | an `ItemList` of the latest records, added by `HomeController` with `addStructuredData()` (the checklist doesn't see it) |
| **Pages** | `WebPage`, `AboutPage`, `ContactPage` (`$structuredDataTypes`) | the type picked per record in the SEO fields: About us is an `AboutPage`, Contacts a `ContactPage` |
| **Posts** | `BlogPosting` (`$structuredDataType`) | `publish_start_date` as `datePublished`, breadcrumbs set in `seoData()`; a cover image for the image sitemap and the alt text advice |
| **Products** | `Product` (`ProvidesStructuredData`) | an `Offer` with price, currency and availability |
| **Events** | `Event` (`ProvidesStructuredData`) | dates, a `Place` and a `VirtualLocation` |
| **FAQs** | `FAQPage` (`Schema::faq()`) | translatable questions in a JSON repeater |

`WorkbenchServiceProvider` sets the organization's name and logo, the site search and the llms.txt summary; Products, Events and FAQs implement `ProvidesMarkdown` (`/llms.txt`, `/en/faqs/1/shipping-faq.md`). The modules implement `Linkable`: see them in SEO → Sitemap and at `/sitemap.xml`. Their public pages, with the head tags, are at `/{locale}` (Home) and `/{locale}/{module}/{id}/{slug}` (`/en/products/1/steel-bottle`): paste one into the Schema Markup Validator as code (the tools can't reach `127.0.0.1`). Rename a record to see the redirect from its old URL in its SEO accordion and in SEO → Redirects; the SEO settings are at **SEO → Settings** (testbench.yaml links their view into the skeleton; the tests point `settings_section` elsewhere so they don't see it). `testbench.yaml` sets `APP_URL` to the address of `testbench serve --port=8765`, which the links of the checklist, the sitemap and the redirects use: with another port, change both. Its namespace is `Workbench\App` (`twill.namespace`), and `WorkbenchServiceProvider` registers its routes (`workbench/routes/twill.php`) and navigation, because Twill looks for them in the app.

To reset the database, delete `vendor/orchestra/testbench-core/laravel/database/database.sqlite` and run `composer build` again.

## Commands

```bash
composer test       # Pest
composer analyse    # PHPStan (Larastan)
composer format     # Pint
composer lint       # Pint + PHPStan
php vendor/bin/testbench <command>   # artisan in the workbench
```

Tests render the admin pages with a stand-in for Twill's layout (`tests/Fixtures/views`), because the real one needs the built Twill assets.

PHPStan also analyses `tests/Fixtures`: it checks a trait only in the context of the classes that use it, and the package's repository traits are used only there.

## CI

GitHub Actions run the tests on every supported PHP × Laravel, with the lowest and the stable dependencies, plus PHPStan and Pint, which commits its fixes. `composer audit` runs on the stable dependencies only.

## Dependencies

`composer.lock` is not committed. Never install a release younger than 7 days: start from a lock whose versions are older (for example the one of TwillTranslationHandler) and update single packages.

## Structure

```
src/
├── Meta/                           # SEO fields: Metadata models, HasSeoMetadata,
│                                   # HandleSeoMetadata, SeoFieldset, MetaFeature,
│                                   # TwillSettingsSiteDefaults, SetsSeoMetadata
├── Images/                         # RecordImages (Twill medias), ImagesFeature
├── Sitemap/                        # HandleSitemap, SitemapFeature
├── Redirects/RedirectTargets.php   # The modules a redirect can lead to
├── Twill/Capsules/SitemapItems/    # SEO → Sitemap: the sitemap_items module
├── Twill/Capsules/Redirects/       # SEO → Redirects: the redirects module
├── Twill/Capsules/NotFoundUrls/    # SEO → 404: the not_found_urls module
├── Twill/Concerns/IsTwillModule.php  # Makes a model of laravel-seo-geo one of a Twill module
├── Twill/Concerns/EscapesListing.php # Escaped listing cells (Twill renders them as HTML)
├── Http/Controllers/
│   └── SeoStatusController.php     # Admin checklist page
└── TwillSeoGeoServiceProvider.php  # Config, views, admin routes, navigation

config/seo-geo.php                  # Features and models
database/migrations/                # metadata tables (twill-metadata schema), sitemap_items, redirects, not_found_urls
resources/views/status/             # Checklist page
resources/views/fields/             # @seoGeoFields, @seoGeoSettings
resources/stubs/                    # Published views (seo-geo-settings)
workbench/                          # Dev environment (orchestra/testbench)
```

What doesn't need Twill is in [laravel-seo-geo](https://github.com/BrunosCode/laravel-seo-geo): the public routes and middleware, the head, the sync of the sitemap, the redirects, the 404 log. Its provider is registered by `TwillSeoGeoServiceProvider` and left out of the package discovery (`dont-discover`), because both read `config/seo-geo.php` and this package's must come first. The config file here repeats the options of `laravel-seo-geo`: when it adds one, add it here too.

The models of the capsules extend those of `laravel-seo-geo` (`seo-geo.table_models`), so both work on the same rows, soft deletes included.

## Adding a feature

1. Create the feature under `src/<Name>/`, extending `BaseFeature`. When it doesn't need Twill, it belongs in `laravel-seo-geo`.
2. Add its entry to `config/seo-geo.php`, with `enabled`, `class` and its options.
3. Register its routes in `TwillSeoGeoServiceProvider` only when the feature is enabled.
4. Test the behaviour and every check, passing and failing.
