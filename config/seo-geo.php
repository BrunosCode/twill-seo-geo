<?php

use BrunosCode\LaravelSeoGeo\Canonical\CanonicalFeature;
use BrunosCode\LaravelSeoGeo\Head\HeadFeature;
use BrunosCode\LaravelSeoGeo\Hreflang\HreflangFeature;
use BrunosCode\LaravelSeoGeo\IndexNow\IndexNowFeature;
use BrunosCode\LaravelSeoGeo\Llms\DatabaseLlmsSource;
use BrunosCode\LaravelSeoGeo\Llms\LlmsFeature;
use BrunosCode\LaravelSeoGeo\NotFound\DatabaseNotFoundLog;
use BrunosCode\LaravelSeoGeo\NotFound\NotFoundFeature;
use BrunosCode\LaravelSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\LaravelSeoGeo\Redirects\RedirectsFeature;
use BrunosCode\LaravelSeoGeo\Robots\RobotsFeature;
use BrunosCode\LaravelSeoGeo\Sitemap\DatabaseSitemapSource;
use BrunosCode\LaravelSeoGeo\StructuredData\StructuredDataFeature;
use BrunosCode\TwillSeoGeo\Images\ImagesFeature;
use BrunosCode\TwillSeoGeo\Meta\MetaFeature;
use BrunosCode\TwillSeoGeo\Meta\TwillSettingsSiteDefaults;
use BrunosCode\TwillSeoGeo\Sitemap\SitemapFeature;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

// config for BrunosCode/TwillSeoGeo

return [
    /*
    |--------------------------------------------------------------------------
    | Legacy Twill navigation
    |--------------------------------------------------------------------------
    | Set to true to auto-register the SEO entries via the legacy
    | twill-navigation config array. Leave false if your app uses the
    | TwillNavigation builder API and you register the entries yourself.
    */
    'legacy-twill-navigation' => true,

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    | The locales of the public site. Empty: the translatable.locales of Twill.
    */
    'locales' => [],

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    | Every feature can be switched off with `enabled`, or swapped for your own
    | class implementing BrunosCode\LaravelSeoGeo\Status\Feature. The other
    | keys of an entry are the feature's options. The SEO checklist in the
    | admin lists the features in this order.
    */
    'features' => [
        // SEO fields per model, in the metadata tables of twill-metadata.
        'meta' => [
            'enabled' => true,
            'class' => MetaFeature::class,
            'og_type_options' => [
                ['value' => 'website', 'label' => 'Website'],
                ['value' => 'article', 'label' => 'Article'],
                ['value' => 'book', 'label' => 'Book'],
                ['value' => 'profile', 'label' => 'Profile'],
            ],
            'card_type_options' => [
                ['value' => 'summary', 'label' => 'Summary'],
                ['value' => 'summary_large_image', 'label' => 'Summary with Large Image'],
                ['value' => 'app', 'label' => 'App'],
                ['value' => 'player', 'label' => 'Player'],
            ],
            // The lengths the SEO accordion advises, in characters: [min, max].
            // Search engines cut by width, about 60 and 160 characters.
            'lengths' => [
                'title' => [30, 60],
                'description' => [70, 160],
            ],
            // The SEO fields an editor should fill in every record, per locale:
            // the listing column and quick filter of ListsSeoGaps and the
            // checklist count them. Among title, description, og_title,
            // og_description, canonical_url, og_image. Empty: none.
            'required' => ['title', 'description'],
            // Crops of the og_image media role, added to the $mediasParams of
            // every model with HasSeoMetadata (a model can define its own).
            'og_image_crops' => [
                'default' => [
                    [
                        'name' => 'default',
                        'ratio' => 1.91 / 1,
                        'minValues' => ['width' => 1200, 'height' => 627],
                    ],
                ],
            ],
            // What an empty field falls back to, as in twill-metadata: a
            // column of the model (false for none). og_image takes a media
            // ['role' => ..., 'crop' => ...]. A model overrides these with
            // its $metadataFallbacks property.
            'fallbacks' => [
                'title' => 'title',
                'description' => false,
            ],
        ],

        // The SEO tags of the <head>: <x-seo-geo::head /> in the layout.
        'head' => [
            'enabled' => true,
            'class' => HeadFeature::class,
            // Where the site name, default image and X handle come from: by
            // default the Twill settings section of twill-metadata, falling
            // back to the values below. A string, or an array keyed by locale;
            // an empty site_name uses app.name.
            'site_defaults' => TwillSettingsSiteDefaults::class,
            'settings_section' => 'seo.metadata',
            'site_name' => null,
            // For the pages without a description and a fallback, such as the
            // home. The advice still asks for one.
            'default_description' => null,
            'default_image' => null,
            'twitter_site' => null,
            // Between the page title and the site name, when the title falls back.
            'title_separator' => ' - ',
            // The codes of the webmaster tools, defaults of the fields in
            // SEO → Settings: the code, or the whole <meta> tag they show.
            'verification' => [
                'google' => null,
                'bing' => null,
                'yandex' => null,
                'facebook' => null,
                'pinterest' => null,
            ],
            // Links in the checklist, over Google Search Console and Bing
            // Webmaster Tools.
            'links' => [],
        ],

        // The default canonical: the URL without query string, except these
        // parameters. A canonical written in the SEO fields wins.
        'canonical' => [
            'enabled' => true,
            'class' => CanonicalFeature::class,
            // Kept only when it is an integer greater than 1 (null: never).
            'pagination_parameter' => 'page',
            // Kept as they are, when not empty, in this order: parameters
            // that make a different page worth indexing (a filter with its
            // own content, for example). Never tracking parameters.
            'query_parameters' => [],
            // The canonical is on app.url. The other hosts of the site, when it
            // has more than one (a domain per language): ['www.example.it'].
            'hosts' => [],
        ],

        // The same page in the other locales: <link rel="alternate"
        // hreflang> in the head (from Linkable::sitemapUrls()) and
        // xhtml:link in the sitemap.
        'hreflang' => [
            'enabled' => true,
            'class' => HreflangFeature::class,
            // locale => hreflang code, for the locales that aren't one
            // already: ['it' => 'it-IT', 'zh_TW' => 'zh-Hant-TW']. The others
            // are used as they are, "_" turned into "-".
            'codes' => [],
            // The locale of the URL for the users of other languages: null
            // for app.fallback_locale, false for no x-default.
            'x_default' => null,
        ],

        // schema.org JSON-LD in the head, one graph per page: the
        // organization, the site, the page (with its dates and breadcrumbs),
        // the article for the editorial types, and the page's own nodes.
        'structured_data' => [
            'enabled' => true,
            'class' => StructuredDataFeature::class,
            // Who publishes the site. Each value is the default of the field
            // with the same name in SEO → Settings, which wins when filled.
            'organization' => [
                // Organization, or a more precise type of `types`.
                'type' => 'Organization',
                // null: the site name.
                'name' => null,
                'legal_name' => null,
                // URL or path of the logo, at least 112x112 px.
                'logo' => null,
                // The organization's profiles: LinkedIn, Instagram, Wikipedia...
                'same_as' => [],
                'email' => null,
                'telephone' => null,
                'vat_id' => null,
                // street, postal_code, city, region, country (ISO 3166, e.g. IT).
                'address' => [],
                // For the LocalBusiness types: 'Mo-Fr 09:00-18:00', 'Sa 09:00-12:00'.
                'opening_hours' => [],
            ],
            // The types offered by the settings.
            'organization_types' => [
                'Organization', 'Corporation', 'LocalBusiness', 'Store', 'Restaurant',
                'ProfessionalService', 'EducationalOrganization', 'NGO', 'NewsMediaOrganization',
            ],
            // The site search, for a SearchAction:
            // '/search?q={search_term_string}'. null: none.
            'search_url' => null,
            // Links in the checklist, over the Rich Results Test and the
            // Schema Markup Validator of the home page.
            'links' => [],
        ],

        // The images of the pages: the alt text advice and the image sitemap.
        // A model's images are its Twill medias and those of its blocks,
        // without og_image; $seoImageRoles keeps some roles, ProvidesSeoImages
        // lists them by hand.
        'images' => [
            'enabled' => true,
            'class' => ImagesFeature::class,
            // <image:image> in the sitemap, kept at each sync.
            'sitemap' => true,
            'links' => [],
        ],

        // /sitemap.xml and a sitemap per locale, from the Linkable models in
        // `models`, kept in the sitemap_items table (SEO → Sitemap).
        'sitemap' => [
            'enabled' => true,
            'class' => SitemapFeature::class,
            // Where the URLs come from: a class implementing
            // BrunosCode\LaravelSeoGeo\Sitemap\SitemapSource.
            'source' => DatabaseSitemapSource::class,
            // URLs per sitemap: past them a locale gets a second one. The
            // protocol allows 50,000 and 50 MB, and the images count too.
            'max_urls' => 10000,
            // Links in the checklist, over the one to the package's
            // sitemap.xml: label => URL, null removes one.
            'links' => [],
        ],

        // IndexNow (indexnow.org): the sitemap URLs that appear, change or
        // go away are submitted to Bing, Yandex, Seznam, Naver... when the
        // request or the queued job ends. Off by default: it calls an
        // external service.
        'indexnow' => [
            'enabled' => env('SEO_GEO_INDEXNOW', false),
            'class' => IndexNowFeature::class,
            // 8–128 letters, digits or dashes; served at /{key}.txt.
            'key' => env('SEO_GEO_INDEXNOW_KEY'),
            // Where it submits from; null: robots.indexable_environments.
            'environments' => null,
            'endpoint' => 'https://api.indexnow.org/indexnow',
            // null: after the response, in the same process; else a queue
            // connection (and `queue`) for a worker.
            'queue_connection' => null,
            'queue' => null,
            'links' => [],
        ],

        // Redirects from the redirects table (SEO → Redirects), the existing
        // one included. A public URL of a record that changes redirects to
        // the new one by itself.
        'redirects' => [
            'enabled' => true,
            'class' => RedirectsFeature::class,
            // Where the redirects come from: a class implementing
            // BrunosCode\LaravelSeoGeo\Redirects\RedirectSource.
            'source' => DatabaseRedirectSource::class,
            // Laravel answers the redirects (global middleware). Off when
            // nginx answers them: php artisan seo-geo:redirects:nginx.
            'middleware' => true,
            // Paths the middleware never redirects, as for Request::is();
            // null: the Twill admin (twill.admin_app_path).
            'except' => null,
            // A 301 from the old URL when a record's public URL changes.
            'on_url_change' => true,
            // The Twill modules a redirect can lead to (a browser in the
            // redirect form): [['model' => Page::class, 'route_prefix' =>
            // null, 'label' => 'Pages'], ...]. null: the Linkable models in
            // `models`, as modules without a route prefix.
            'targets' => null,
            // The locales of the redirects "in every locale"; null:
            // seo-geo.locales.
            'locales' => null,
            // The cache store of the redirects; null: the default one.
            'cache_store' => null,
        ],

        // The paths answered with a 404, counted in SEO → 404 to redirect
        // them. Off where nginx answers the 404s itself (static files).
        'not_found' => [
            'enabled' => true,
            'class' => NotFoundFeature::class,
            // Where they are counted: a class implementing
            // BrunosCode\LaravelSeoGeo\NotFound\NotFoundLog.
            'log' => DatabaseNotFoundLog::class,
            // Paths never counted, as for Request::is(): bots probing for
            // other software, files browsers ask for by themselves. The
            // Twill admin is added.
            'ignore' => [
                'wp-*', '*.php', '.env', '.git/*', '.well-known/*', 'cgi-bin/*',
                '*.map', 'favicon.ico', 'apple-touch-icon*', 'browserconfig.xml',
            ],
            // Past this many paths only the ones already there are counted.
            'max_rows' => 10000,
            // The checklist flags the paths with at least these hits.
            'hits_to_check' => 10,
        ],

        // /llms.txt: the pages of the sitemap for AI assistants, a section
        // per model, and each page in Markdown at its URL plus ".md".
        'llms' => [
            'enabled' => true,
            'class' => LlmsFeature::class,
            // Where the links and the Markdown come from: a class implementing
            // BrunosCode\LaravelSeoGeo\Llms\LlmsSource.
            'source' => DatabaseLlmsSource::class,
            // The locale of the links; null: app.locale.
            'locale' => null,
            // The text over the links, defaults of the fields in SEO → Settings.
            'summary' => null,
            'details' => null,
            // The Markdown versions (/en/about.md), linked from llms.txt and
            // from the head of the page.
            'markdown_pages' => true,
            // The cache of the links, emptied when a sitemap URL changes.
            'cache_store' => null,
            // Links in the checklist, over llms.txt and a page in Markdown.
            'links' => [],
        ],

        'robots' => [
            'enabled' => true,
            'class' => RobotsFeature::class,
            // Environments search engines may crawl: everywhere else
            // /robots.txt disallows everything.
            'indexable_environments' => ['production'],
            // The robots.txt served in those environments. Without the file
            // every crawler is allowed.
            'file' => resource_path('robots/production.txt'),
            // The link to sitemap.xml at the end, unless the file has one.
            'sitemap' => true,
            // The checklist asks app.url for /robots.txt, in those
            // environments: a web server may answer it with a 404.
            'check_public_url' => true,
            // Everywhere else, every response gets X-Robots-Tag: noindex.
            'noindex_header' => true,
            // Links in the checklist, over the one to the package's
            // robots.txt: label => URL, null removes one. For a robots.txt
            // the package doesn't serve: ['robots.txt' => 'https://…'].
            'links' => [],
            // AI crawlers, appended to the file. 'allow': they follow the
            // rules for every crawler (*); 'disallow': the site is closed to
            // them. Closing the search ones keeps the site out of the answers
            // of ChatGPT, Claude, Perplexity...: the GEO side of SEO.
            'ai_crawlers' => [
                // Collect content to train models.
                'training' => 'allow',
                // Fetch pages to answer or cite them in AI search and assistants.
                'search' => 'allow',
                // A crawler => its own policy, over its kind's.
                'overrides' => [
                    // 'Bytespider' => 'disallow',
                ],
                // The crawlers and their kind. December 2026: check the
                // vendors' docs, new ones appear.
                'bots' => [
                    'GPTBot' => 'training',             // OpenAI
                    'ClaudeBot' => 'training',          // Anthropic
                    'Google-Extended' => 'training',    // Gemini (not Google Search)
                    'Applebot-Extended' => 'training',  // Apple Intelligence (not Applebot)
                    'CCBot' => 'training',              // Common Crawl, used by many models
                    'Meta-ExternalAgent' => 'training', // Meta
                    'Bytespider' => 'training',         // ByteDance
                    'OAI-SearchBot' => 'search',        // ChatGPT search
                    'ChatGPT-User' => 'search',         // ChatGPT fetching a page for a user
                    'Claude-SearchBot' => 'search',     // Claude search
                    'Claude-User' => 'search',          // Claude fetching a page for a user
                    'PerplexityBot' => 'search',        // Perplexity
                    'Perplexity-User' => 'search',      // Perplexity fetching a page for a user
                    'DuckAssistBot' => 'search',        // DuckDuckGo answers
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    | The models the SEO checklist inspects, one per type of public page:
    | for each of them it shows which per-model features they implement.
    */
    'models' => [
        // App\Models\Page::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Table models
    |--------------------------------------------------------------------------
    | The Eloquent classes of the listings in the SEO section. Your own class
    | must extend these: Twill edits them.
    */
    'table_models' => [
        'sitemap_item' => SitemapItem::class,
        'redirect' => Redirect::class,
        'not_found_url' => NotFoundUrl::class,
    ],
];
