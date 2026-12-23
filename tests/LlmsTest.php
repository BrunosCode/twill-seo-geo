<?php

use A17\Twill\Models\Block;
use BrunosCode\TwillSeoGeo\Core\Head\SeoContext;
use BrunosCode\TwillSeoGeo\Core\Head\SeoData;
use BrunosCode\TwillSeoGeo\Core\Llms\LlmsTxt;
use BrunosCode\TwillSeoGeo\Core\Llms\Markdown;
use BrunosCode\TwillSeoGeo\Core\Llms\ProvidesMarkdown;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Llms\DatabaseLlmsSource;
use BrunosCode\TwillSeoGeo\Meta\TwillSettingsSiteDefaults;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\TypedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    $this->artisan('migrate')->assertSuccessful(); // Twill's tables and the package's
    createArticlesTables();
    config([
        'app.name' => 'Demo site',
        'seo-geo.models' => [Article::class],
        'seo-geo.features.llms.summary' => 'Demo makes demos.',
    ]);
    $this->repository = app(ArticleRepository::class);
});

function publishedArticle(ArticleRepository $repository, array $title, array $metadata = []): Article
{
    return $repository->create($metadata + [
        'published' => true,
        'title' => $title,
        'languages' => array_map(fn ($locale) => ['value' => $locale, 'published' => true], array_keys($title)),
    ]);
}

it('maps a page URL to its Markdown version and back', function () {
    expect(Markdown::urlFor('https://www.example.test/en/about'))->toBe('https://www.example.test/en/about.md')
        ->and(Markdown::urlFor('https://www.example.test/en/about/'))->toBe('https://www.example.test/en/about.md')
        ->and(Markdown::urlFor('https://www.example.test/'))->toBe('https://www.example.test/index.md')
        ->and(Markdown::urlFor('http://127.0.0.1:8765'))->toBe('http://127.0.0.1:8765/index.md')
        ->and(Markdown::pagePath('/en/about.md'))->toBe('/en/about')
        ->and(Markdown::pagePath('/index.md'))->toBe('/')
        ->and(Markdown::pagePath('/en/about'))->toBeNull()
        ->and(Markdown::pagePath('/.md'))->toBeNull();
});

it('converts simple HTML to Markdown', function () {
    $html = '<h2>Who we are</h2><p>We make <strong>demos</strong> and <em>tests</em>, see <a href="https://example.test/a b">the list</a>.<br>Since 2003.</p>'
        .'<ul><li>One</li><li>Two</li></ul><ol><li>First</li><li>Second</li></ol><blockquote>A quote</blockquote><script>alert(1)</script><p>Caffè &amp; più</p>';

    expect(Markdown::fromHtml($html))->toBe(implode("\n", [
        '## Who we are',
        '',
        'We make **demos** and *tests*, see [the list](https://example.test/a%20b).  ',
        'Since 2003.',
        '',
        '- One',
        '- Two',
        '',
        '1. First',
        '2. Second',
        '',
        '> A quote',
        '',
        'Caffè & più',
    ]))->and(Markdown::fromHtml(''))->toBe('');
});

it('writes llms.txt with the optional section last', function () {
    $text = LlmsTxt::render('Demo', 'Demo makes demos.', "Ask us.\n\n- Milan", [
        LlmsTxt::OPTIONAL => [['title' => 'Old news', 'url' => 'https://example.test/old.md']],
        'Pages' => [['title' => 'About [us]', 'url' => 'https://example.test/about.md', 'description' => "Who\nwe are."]],
        'Empty' => [],
    ]);

    expect($text)->toBe(implode("\n", [
        '# Demo',
        '',
        '> Demo makes demos.',
        '',
        'Ask us.',
        '',
        '- Milan',
        '',
        '## Pages',
        '',
        '- [About \[us\]](https://example.test/about.md): Who we are.',
        '',
        '## Optional',
        '',
        '- [Old news](https://example.test/old.md)',
        '',
    ]));
});

it('serves llms.txt from the pages of the sitemap, in one locale', function () {
    publishedArticle($this->repository, ['en' => 'Hello', 'it' => 'Ciao'], ['metadata[description]' => ['en' => 'A greeting.']]);
    publishedArticle($this->repository, ['it' => 'Solo italiano']);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee("# Demo site\n\n> Demo makes demos.\n\n## Articles\n\n- [Hello](http://localhost/en/articles/hello.md): A greeting.\n", false)
        ->assertDontSee('Solo italiano');

    config(['seo-geo.features.llms.locale' => 'it']);
    DatabaseLlmsSource::forget();

    $this->get('/llms.txt')->assertSee('- [Ciao](http://localhost/it/articles/ciao.md)', false)->assertSee('Solo italiano');
});

it('follows the records: renamed, left out, or out of the sitemap', function () {
    $article = publishedArticle($this->repository, ['en' => 'Hello']);
    $this->get('/llms.txt')->assertSee('[Hello]', false);

    $this->repository->update($article->id, ['title' => ['en' => 'Hi there'], 'languages' => [['value' => 'en', 'published' => true]]]);
    $this->get('/llms.txt')->assertSee('[Hi there](http://localhost/en/articles/hi-there.md)', false)->assertDontSee('[Hello]', false);

    $this->repository->update($article->id, ['published' => false]);
    $this->get('/llms.txt')->assertDontSee('Hi there');
});

it('links the pages themselves when the Markdown versions are off', function () {
    config(['seo-geo.features.llms.markdown_pages' => false]);
    publishedArticle($this->repository, ['en' => 'Hello']);

    $this->get('/llms.txt')->assertSee('- [Hello](http://localhost/en/articles/hello)', false);
});

it('names the section after $llmsSection, or leaves the model out', function () {
    expect(DatabaseLlmsSource::sectionOf(Article::class))->toBe('Articles')
        ->and(DatabaseLlmsSource::sectionOf((new class extends Article
        {
            public $llmsSection = 'Optional';
        })::class))->toBe('Optional')
        ->and(DatabaseLlmsSource::sectionOf((new class extends Article
        {
            public $llmsSection = false;
        })::class))->toBeNull();
});

it('serves the Markdown version of a page at its URL plus .md', function () {
    publishedArticle($this->repository, ['en' => 'Hello', 'it' => 'Ciao'], ['metadata[description]' => ['en' => 'A greeting.', 'it' => 'Un saluto.']]);

    $this->get('/it/articles/ciao.md')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertHeader('Link', '<http://localhost/it/articles/ciao>; rel="canonical"')
        ->assertContent("# Ciao\n\n> Un saluto.\n\nSource: <http://localhost/it/articles/ciao>\n");

    $this->get('/en/articles/missing.md')->assertNotFound();
    $this->post('/en/articles/hello.md')->assertNotFound();
});

it('adds the body of a model that provides its Markdown', function () {
    $model = new class extends Article implements ProvidesMarkdown
    {
        public function toMarkdown(): string
        {
            return Markdown::fromHtml('<p>Body in <strong>'.app()->getLocale().'</strong></p>');
        }
    };
    $repository = new ArticleRepository($model);
    publishedArticle($repository, ['en' => 'Hello', 'it' => 'Ciao']);

    $this->get('/it/articles/ciao.md')->assertContent("# Ciao\n\nBody in **it**\n\nSource: <http://localhost/it/articles/ciao>\n");
});

it('links the Markdown version from the head of an indexable page', function () {
    $context = fn (SeoData $data) => app(SeoContext::class)->set($data);
    $alternates = ['en' => 'http://localhost/en/hello', 'it' => 'http://localhost/it/ciao'];
    $this->get('/en/hello');
    app()->setLocale('en');

    $context(new SeoData(title: 'Hello', alternates: $alternates, canonicalUrl: 'http://localhost/en/hello'));
    expect(Blade::render('<x-seo-geo::head />'))->toContain('<link rel="alternate" type="text/markdown" href="http://localhost/en/hello.md">');

    $context(new SeoData(title: 'Hello', alternates: $alternates, canonicalUrl: 'http://localhost/en/hello', noindex: true));
    expect(Blade::render('<x-seo-geo::head />'))->not->toContain('text/markdown');

    $context(new SeoData(title: 'Hello', alternates: $alternates, canonicalUrl: 'http://localhost/en/other'));
    expect(Blade::render('<x-seo-geo::head />'))->not->toContain('text/markdown');

    config(['seo-geo.features.llms.markdown_pages' => false]);
    $context(new SeoData(title: 'Hello', alternates: $alternates, canonicalUrl: 'http://localhost/en/hello'));
    expect(Blade::render('<x-seo-geo::head />'))->not->toContain('text/markdown');
});

it('takes the summary and the details from the SEO settings over the config', function () {
    config(['seo-geo.features.llms.details' => 'From the config.']);
    $block = Mockery::mock(Block::class)->makePartial();
    $block->content = ['llms_summary' => 'From the settings.', 'llms_details' => ''];
    $defaults = new class($block) extends TwillSettingsSiteDefaults
    {
        public function __construct(private Block $block) {}

        protected function settings(): ?Block
        {
            return $this->block;
        }
    };

    expect($defaults->llms())->toBe(['summary' => 'From the settings.', 'details' => 'From the config.']);
});

it('checks llms.txt and links it with a page in Markdown', function () {
    publishedArticle($this->repository, ['en' => 'Hello']);
    app()->forgetInstance(FeatureRegistry::class);
    $feature = app(FeatureRegistry::class)->get('llms');
    $checks = collect($feature->checks())->keyBy('label');

    expect($checks['/llms.txt is served by the package']->passed)->toBeTrue()
        ->and($checks['The site has a summary']->passed)->toBeTrue()
        ->and($checks['llms.txt lists pages in en']->passed)->toBeTrue()
        ->and($feature->links())->toBe(['llms.txt' => 'http://localhost/llms.txt', 'A page in Markdown' => 'http://localhost/en/articles/hello.md'])
        ->and(collect($feature->modelChecks(Article::class))->pluck('passed')->all())->toBe([true, false])
        ->and($feature->modelSummary(Article::class))->toBe('Section: Articles')
        ->and($feature->modelSummary(TypedArticle::class))->toBe('Section: Typed Articles');
});
