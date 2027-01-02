<?php

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Models\Block;
use A17\Twill\Models\Media;
use A17\Twill\Services\Settings\SettingsGroup;
use BrunosCode\LaravelSeoGeo\Head\SeoContext;
use BrunosCode\LaravelSeoGeo\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Meta\TwillSettingsSiteDefaults;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Controllers\ArticleController;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\TypedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->artisan('migrate')->assertSuccessful(); // Twill's tables and the package's
    createArticlesTables();
    config(['app.name' => 'Demo site']);
    $this->repository = app(ArticleRepository::class);
    $this->article = $this->repository->create(seoForm([]));
});

function attachImage(Article $article, string $role, string $crop = 'default'): Media
{
    $media = Media::create(['uuid' => "uuid-{$role}/image.jpg", 'filename' => 'image.jpg', 'width' => 1200, 'height' => 627]);
    $article->medias()->attach($media->id, [
        'role' => $role, 'crop' => $crop, 'locale' => 'en', 'ratio' => 'default', 'metadatas' => '{}',
        'crop_x' => 0, 'crop_y' => 0, 'crop_w' => 1200, 'crop_h' => 627,
    ]);

    return $media;
}

it('reads the SEO fields in the current locale', function () {
    $this->repository->update($this->article->id, seoForm([
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
        'metadata[description]' => ['en' => 'Text', 'it' => 'Testo'],
        'metadata[canonical_url]' => ['en' => 'https://example.com/en'],
        'metadata[noindex]' => true,
        'metadata[og_type]' => 'article',
        'metadata[card_type]' => 'summary',
    ]));
    app()->setLocale('it');

    $data = Article::find($this->article->id)->seoData();

    expect($data->title)->toBe('Titolo SEO')
        ->and($data->description)->toBe('Testo')
        ->and($data->noindex)->toBeTrue()
        ->and($data->nofollow)->toBeFalse()
        ->and($data->ogType)->toBe('article')
        ->and($data->ogTitle)->toBe('Titolo SEO')
        ->and($data->ogDescription)->toBe('Testo')
        ->and($data->twitterCard)->toBe('summary');
});

it('falls back to the model title plus the site name, as twill-metadata', function () {
    $data = $this->article->fresh()->seoData();

    expect($data->title)->toBe('Hello - Demo site')
        ->and($data->ogTitle)->toBe('Hello - Demo site')
        ->and($data->name)->toBe('Hello')
        ->and($data->description)->toBeNull();
});

it('names the page in the structured data without the site name, or as the editor wrote it', function () {
    $this->repository->update($this->article->id, seoForm(['metadata[title]' => ['en' => 'Hello | Brand']]));

    expect($this->article->fresh()->seoData()->name)->toBe('Hello | Brand');
});

it('falls back to the columns of seo-geo.features.meta.fallbacks', function () {
    config(['seo-geo.features.meta.fallbacks.description' => 'title']);

    expect($this->article->fresh()->seoData()->description)->toBe('Hello');
});

it('falls back to the model defaults for og_type and card_type', function () {
    $article = new class extends Article
    {
        public $metadataDefaultOgType = 'article';

        public $metadataDefaultCardType = 'summary_large_image';
    };

    expect($article->seoData()->ogType)->toBe('article')
        ->and($article->seoData()->twitterCard)->toBe('summary_large_image');
});

it('uses the og_image, else the first image of the model', function () {
    expect($this->article->fresh()->seoData()->ogImage)->toBeNull();

    attachImage($this->article, 'cover');
    expect($this->article->fresh()->seoData()->ogImage)->toContain('uuid-cover');

    attachImage($this->article, 'og_image');
    expect($this->article->fresh()->seoData()->ogImage)->toContain('uuid-og_image');
});

it('prints the head of the page a controller sets, as with twill-metadata', function () {
    $html = app(ArticleController::class)->show($this->article->fresh());

    expect($html)->toContain('<title>Hello - Demo site</title>');
});

it('reads the site defaults from the config when the app has no SEO settings', function () {
    config(['seo-geo.features.head.site_name' => 'Configured']);

    expect($this->article->fresh()->seoData()->title)->toBe('Hello - Configured');
});

describe('with the SEO settings section of twill-metadata', function () {
    beforeEach(function () {
        // Its own group: the workbench links resources/views/twill/settings/seo.
        config(['seo-geo.features.head.settings_section' => 'seogeotest.metadata']);
        File::ensureDirectoryExists(resource_path('views/twill/settings/seogeotest'));
        File::put(resource_path('views/twill/settings/seogeotest/metadata.blade.php'), '@seoGeoSettings');
        TwillAppSettings::registerSettingsGroup(SettingsGroup::make()->name('seogeotest')->label('SEO'));
    });

    afterEach(function () {
        File::deleteDirectory(resource_path('views/twill/settings/seogeotest'));
    });

    it('reads the site name and X handle from the settings', function () {
        TwillAppSettings::getGroupForName('seogeotest')->getSettingsModel()->blocks()->create([
            'editor_name' => 'metadata',
            'type' => 'appSettings.seogeotest.metadata',
            'position' => 1,
            'content' => ['site_title' => ['en' => 'From settings'], 'site_twitter' => ['en' => '@settings']],
        ]);

        expect($this->article->fresh()->seoData()->title)->toBe('Hello - From settings')
            ->and(app(SiteDefaults::class)->twitterSite())->toBe('@settings');
    });

    it('falls back to the config while the section is empty', function () {
        expect($this->article->fresh()->seoData()->title)->toBe('Hello - Demo site');
    });
});

it('falls back to the config when the settings group has no views', function () {
    config(['seo-geo.features.head.settings_section' => 'seogeoviewless.metadata']);
    TwillAppSettings::registerSettingsGroup(SettingsGroup::make()->name('seogeoviewless')->label('SEO'));

    expect($this->article->fresh()->seoData()->title)->toBe('Hello - Demo site');
});

it('saves the page type a record picks among its model types', function () {
    $repository = new ArticleRepository(new TypedArticle);
    $article = $repository->create(['published' => true, 'title' => ['en' => 'About', 'it' => 'Chi siamo']]);

    $repository->update($article->id, seoForm(['metadata[schema_type]' => 'AboutPage']));
    $article = TypedArticle::query()->findOrFail($article->id);

    expect($article->seoData()->schemaType)->toBe('AboutPage')
        ->and($repository->getFormFields($article)['metadata']['schema_type'])->toBe('AboutPage');

    // A type the model no longer offers falls back to the default.
    $article->metadata->update(['schema_type' => 'Product']);

    expect($article->fresh()->seoData()->schemaType)->toBe('WebPage')
        ->and($this->article->seoData()->schemaType)->toBe('WebPage');
});

it('takes the default description from the SEO settings over the config, for a page without one', function () {
    config(['seo-geo.features.head.default_description' => 'From the config.']);
    $block = new Block;
    $block->content = ['default_description' => ['en' => 'From the settings.']];

    $defaults = new class($block) extends TwillSettingsSiteDefaults
    {
        public function __construct(private Block $block) {}

        protected function settings(): ?Block
        {
            return $this->block;
        }
    };

    expect($defaults->defaultDescription())->toBe('From the settings.')
        ->and((new TwillSettingsSiteDefaults)->defaultDescription())->toBe('From the config.');

    app()->instance(SiteDefaults::class, $defaults);
    app(SeoContext::class)->for($this->article->fresh());

    expect(Blade::render('<x-seo-geo::head />'))->toContain('<meta name="description" content="From the settings.">')
        ->and(app(SeoContext::class)->tags()->toHtml('data-inertia'))->toBeArray()->not->toBeEmpty();
});
