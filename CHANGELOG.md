# Changelog

All notable changes to `twill-seo-geo` will be documented in this file.

## v0.3.0 — Built on laravel-seo-geo - 2027-01-02

The public side of the package now comes from [laravel-seo-geo](https://github.com/BrunosCode/laravel-seo-geo), which also works without Twill. This package keeps the Twill side: form fields, medias, settings, listings and the checklist.

### Breaking

- **BREAKING: PHP 8.3 and Laravel 12 are the minimum.** Laravel 11 and PHP 8.2 stay on 0.2.
- **BREAKING: many classes change namespace.** `BrunosCode\TwillSeoGeo\Core\X` is now `BrunosCode\LaravelSeoGeo\X`. So are the `IndexNow`, `Llms` and `NotFound` namespaces, `DatabaseRedirectSource`, `RedirectsFeature` and its listeners, and the commands, events, source and sync of the sitemap.

To upgrade:

1. Rename the classes **before** updating: with the old names in `config/seo-geo.php` the app doesn't boot.
   
   ```bash
   grep -rlF 'BrunosCode\TwillSeoGeo' app config routes resources tests database | xargs perl -pi -e 's/BrunosCode\\TwillSeoGeo\\(?:Core\\|(?=(?:IndexNow|Llms|NotFound)\\|Redirects\\(?:DatabaseRedirectSource|RedirectsFeature|Listeners)|Sitemap\\(?:Commands|Events|DatabaseSitemapSource|SeoDuplicates|SitemapSync)))/BrunosCode\\LaravelSeoGeo\\/g'
   ```
2. `composer require brunoscode/twill-seo-geo:^0.3`
   
3. `php artisan optimize:clear`
   

The tables don't change. A config published with 0.2 works as it is: copy the new keys only to change them. Don't run `seo-geo:install`, which is for apps without Twill.

### Added

- **The head tags as data, for Inertia.** `app(SeoContext::class)->tags()` gives what `<x-seo-geo::head />` prints. Setup for Inertia 3, 2 and 1.3 in the [README of laravel-seo-geo](https://github.com/BrunosCode/laravel-seo-geo#head-tags). (#4)
- **A default description**, in SEO → Settings or `head.default_description`, for the pages without one. (#5)
- **The checklist asks the public URL for `/robots.txt`.** Some nginx configs answer it with a 404 before Laravel does; the README has the rule to add. (#3)
- **Large sitemaps are split.** Past `sitemap.max_urls`, 10,000 by default, a locale gets a second file.
- New config keys: `locales`, `canonical.hosts`, `robots.sitemap`, `robots.check_public_url` and `table_models`, to extend the models of the listings.

### Fixed

- **An app that builds its navigation with `TwillNavigation` boots.** The SEO entry goes in the builder or in the `twill-navigation` config, whichever the app uses. If you had set `legacy-twill-navigation` to `false` for this, set it back to `true` and remove your own entry. (#1)
- **Saving SEO → Settings keeps the default social image and the organization logo.** Twill dropped them, as their crops were missing. Images already deleted have to be attached again. (#2)

### Changed

- **The canonical is on `APP_URL`**, whatever the host of the request. If the site has more than one domain, list the others in `canonical.hosts`.
- **Without `resources/robots/production.txt`, `/robots.txt` allows every crawler in production.** It was a 404. It also links the sitemap: set `robots.sitemap` to `false` to leave it out.
- **A page that goes public wins over a redirect from its URL.** The redirect is deleted when it leads to a record, switched off when it leads to a fixed path.

**Full Changelog**: https://github.com/BrunosCode/twill-seo-geo/compare/v0.2.0...v0.3.0

## v0.2.0 — SEO gaps in the listings - 2026-12-29

### Added

- **Twill listings show the records with empty SEO fields.** `ListsSeoGaps` in a Twill controller adds an SEO column, with the empty fields per locale, and an "SEO incomplete" quick filter. The checklist counts the records per model, with or without the trait. The fields are those of `seo-geo.features.meta.required`, title and description by default; a config published with 0.1.0 needs no change.
- **Laravel Boost skill `twill-seo-geo-development`.** It tells an AI agent how to add a model to the SEO features, the rules to follow and the commands to run. Install it with `php artisan boost:install`.

### Fixed

- **`twill-seo-geo:install` publishes the view of SEO → Settings.** It looked for a tag that does not exist and published nothing, without an error. If SEO → Settings is missing in your admin, run `php artisan vendor:publish --tag=seo-geo-settings`.

### Changed

- The README has a quick start, the supported versions and screenshots. The sitemap example read the slug from the translation, where Twill does not keep it: use `$this->getSlug($locale)`.
- The tests run in CI on Laravel 11, 12 and 13 with PHP 8.2 to 8.5, on the lowest and the stable dependencies.

**Full Changelog**: https://github.com/BrunosCode/twill-seo-geo/compare/v0.1.0...v0.2.0

## 0.1.0 - 2026-12-23

- SEO checklist in the admin (SEO → Checklist): the features in `seo-geo.features` with their checks and links to their public files (found, or from each feature's `links`), and which per-model features the models in `seo-geo.models` implement.
- Redirects on a `redirects` table (SEO → Redirects), to a record (its current URL, per locale, with an optional fallback path when it has none) or to a fixed path or URL: exact match, every locale, query string kept; global middleware with cache or nginx rules (`seo-geo:redirects:nginx`); a 301 to the record when one of its public URLs changes, without chains or redirects hiding a page; per record in a read-only browser of the SEO accordion; checks for duplicates, chains and loops.
- 404 log (SEO → 404): the paths answered with a 404, counted after the response, with noise filters and a cap on the rows; a redirect opens from a path and removes it once published. Package listings escape their values (Twill renders cells as HTML).
- `/llms.txt` from the published sitemap URLs in one locale, a section per model (`$llmsSection`), summary and details from SEO → Settings; each page in Markdown at its URL plus `.md` (`ProvidesMarkdown`, `Markdown::fromHtml()`), linked from the head, with the page as canonical.
- `/robots.txt`: the project's file in the indexable environments, plus the groups closing the site to the AI crawlers set to `disallow` (training and search kinds, per-crawler overrides), `Disallow: /` and `X-Robots-Tag: noindex` everywhere else.
- SEO fields of Twill forms (`HasSeoMetadata`, `HandleSeoMetadata`, `SeoFieldset`, `@seoGeoFields`) in `seo_metadata` and `seo_metadata_translations`, with the schema of twill-metadata and Twill translations; the migration renames twill-metadata's tables, keeping their rows.
- Preview of the page as a search result and a social card in the SEO accordion, per locale, with advice on lengths (`meta.lengths`), social image, noindex, canonical and duplicates; the checklist lists the titles and descriptions shared by public pages (kept in `sitemap_items` at each sync).
- Images: the images of each page from its Twill medias and blocks (`$seoImageRoles`, `ProvidesSeoImages`), in the image sitemap and checked for alt text in the SEO accordion and the checklist.
- IndexNow, off by default: the sitemap URLs that appear, change or go away are submitted when the request ends (or on a queue), only with a valid key and from the indexable environments; the key served at `/{key}.txt`; `seo-geo:indexnow` to submit by hand.
- Verification codes of Google Search Console, Bing, Yandex, Facebook and Pinterest in SEO → Settings (the code or the whole tag), printed in the head; the checklist links Search Console and Bing Webmaster Tools.
- Head tags: `<x-seo-geo::head />` with the fallbacks of twill-metadata, site defaults from its Twill settings section, edited in SEO → Settings (`seo-geo-settings` publishes the view), `SetsSeoMetadata` for controllers.
- Canonical without query string, except the pages after the first and the parameters in `seo-geo.features.canonical.query_parameters`.
- hreflang: the page in the other locales in the head, from `Linkable::sitemapUrls()`, only on indexable pages whose canonical is their own URL; configurable codes and x-default, shared with the sitemap.
- Structured data: one schema.org JSON-LD graph per page (Organization from SEO → Settings over the config, with type, legal name, logo, contacts, VAT ID, address, opening hours and profiles, WebSite with SearchAction, WebPage, Article types, BreadcrumbList, the page's own nodes via `ProvidesStructuredData` or `addStructuredData()`, `Schema::faq()`), publication dates also in `article:*` Open Graph tags; links to the Rich Results Test and the Schema Markup Validator in the checklist, which shows each model's types (`Feature::modelSummary()`); the page named without the site name the fallback title adds (`SeoData::$name`); a page type per record among the model's `$structuredDataTypes`, picked in the SEO fields (`seo_metadata.schema_type`).
- Sitemap: index and a sitemap per locale with alternates, from the `Linkable` models, kept in `sitemap_items` (`HandleSitemap` on save, publish, duplicate, delete and restore; `seo-geo:sitemap:sync`), listed in SEO → Sitemap and, per record, in a read-only browser of the SEO accordion, `SitemapUrlChanged` event.
