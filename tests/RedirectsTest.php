<?php

use A17\Twill\Services\Forms\Fields\Browser;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectProblems;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories\RedirectRepository;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    Route::get('/en/articles/{slug}', fn () => 'article');
    $this->repository = app(ArticleRepository::class);
});

function redirect_(string $source, string $destination, array $attributes = []): Redirect
{
    return Redirect::create($attributes + ['published' => true, 'source' => $source, 'destination' => $destination, 'status' => 301]);
}

function englishArticle(string $title, bool $published = true): array
{
    return [
        'published' => $published,
        'title' => ['en' => $title],
        'languages' => [['value' => 'en', 'published' => true]],
    ];
}

it('redirects an exact path, keeping the query string', function () {
    redirect_('old/page', '/new/page');
    redirect_('/with-query/', '/target?a=1', ['status' => 302]);

    $this->get('/old/page?utm=x')->assertStatus(301)->assertRedirect('http://localhost/new/page?utm=x');
    $this->get('/with-query?b=2')->assertStatus(302)->assertRedirect('http://localhost/target?a=1&b=2');
    $this->get('/old/page/more')->assertNotFound();
    $this->post('/old/page')->assertNotFound(); // only GET and HEAD
});

it('redirects in every locale when the redirect prepends it', function () {
    redirect_('old', 'new', ['auto_prepend_locale' => true]);

    $this->get('/it/old')->assertRedirect('http://localhost/it/new');
    $this->get('/fr/old')->assertNotFound(); // not a locale of the site
    $this->get('/old')->assertNotFound();
});

it('leaves out unpublished redirects and the admin', function () {
    redirect_('off', '/target', ['published' => false]);
    redirect_('admin/login', '/target');

    $this->get('/off')->assertNotFound();
    expect($this->get('/admin/login')->isRedirect('http://localhost/target'))->toBeFalse();
});

it('follows the changes of the redirects through the cache', function () {
    $redirect = redirect_('old', '/first');
    $this->get('/old')->assertRedirect('http://localhost/first');

    $redirect->update(['destination' => '/second']);
    $this->get('/old')->assertRedirect('http://localhost/second');

    app(RedirectRepository::class)->updateBasic([$redirect->id], ['published' => false]); // bulk unpublish: a query
    $this->get('/old')->assertNotFound();
});

it('redirects the old URL when a public URL changes', function () {
    $article = $this->repository->create(englishArticle('Hello'));

    $this->repository->update($article->id, englishArticle('Hello again'));

    $redirect = Redirect::query()->sole();
    expect($redirect->source)->toBe('/en/articles/hello')
        ->and($redirect->destination)->toBe('/en/articles/hello-again')
        ->and($redirect->redirectable_id)->toBe($article->id);
    $this->get('/en/articles/hello')->assertRedirect('http://localhost/en/articles/hello-again');
});

it('leaves no redirect for a URL that was never public', function () {
    $article = $this->repository->create(englishArticle('Draft', published: false));

    $this->repository->update($article->id, englishArticle('Final', published: false));
    $this->repository->update($article->id, englishArticle('Live'));

    expect(Redirect::query()->count())->toBe(0);
});

it('keeps the redirects of a record short and its page reachable', function () {
    $article = $this->repository->create(englishArticle('One'));
    $this->repository->update($article->id, englishArticle('Two'));
    $this->repository->update($article->id, englishArticle('Three'));

    expect(Redirect::query()->pluck('destination', 'source')->all())->toBe([
        '/en/articles/one' => '/en/articles/three',
        '/en/articles/two' => '/en/articles/three',
    ]);

    // Back to the first title: its redirect would hide the page.
    $this->repository->update($article->id, englishArticle('One'));

    expect(Redirect::query()->pluck('destination', 'source')->all())->toBe([
        '/en/articles/two' => '/en/articles/one',
        '/en/articles/three' => '/en/articles/one',
    ]);
    $this->get('/en/articles/one')->assertOk();
});

it('does not redirect URL changes when on_url_change is off', function () {
    config(['seo-geo.features.redirects.on_url_change' => false]);
    $article = $this->repository->create(englishArticle('Hello'));

    $this->repository->update($article->id, englishArticle('Bye'));

    expect(Redirect::query()->count())->toBe(0);
});

it('lists the redirects of a record in its SEO browser', function () {
    $article = $this->repository->create(englishArticle('Hello'));
    $this->repository->update($article->id, englishArticle('Bye'));

    $items = $this->repository->getFormFields($article->fresh())['browsers'][Redirect::BROWSER_FIELD];

    expect($items)->toHaveCount(1)
        ->and($items[0]['name'])->toBe('/en/articles/hello → /en/articles/bye')
        ->and($items[0]['edit'])->toContain('/admin/seo/redirects/');
    expect(collect(SeoFieldset::make()->fields)->contains(
        fn ($field) => $field instanceof Browser && str_contains($field->render()->render(), Redirect::BROWSER_FIELD)
    ))->toBeTrue();
});

it('finds duplicates, chains and loops', function () {
    $problems = new RedirectProblems([
        new RedirectRule('a', '/b'),
        new RedirectRule('b', '/c'),
        new RedirectRule('x', '/y'),
        new RedirectRule('/x/', '/z'),
        new RedirectRule('loop1', '/loop2'),
        new RedirectRule('loop2', '/loop1'),
        new RedirectRule('ext', 'https://elsewhere.test/b'),
    ]);

    expect($problems->duplicates())->toBe(['x'])
        ->and($problems->chains())->toBe(['/a → /b → /c'])
        ->and($problems->loops())->toBe(['/loop1 → /loop2 → /loop1', '/loop2 → /loop1 → /loop2']);
});

it('checks the redirects', function () {
    redirect_('a', '/b');
    redirect_('b', '/c');

    $checks = collect(app(FeatureRegistry::class)->get('redirects')->checks())->keyBy('label');

    expect($checks['The redirects table has the package columns']->passed)->toBeTrue()
        ->and($checks['No chains']->passed)->toBeFalse()
        ->and($checks['No chains']->detail)->toContain('/a → /b → /c')
        ->and($checks['No loops']->passed)->toBeTrue();
});

it('writes the redirects for nginx', function () {
    redirect_('old', '/new');
    redirect_('loc', 'dest', ['auto_prepend_locale' => true, 'status' => 302]);
    redirect_('q', '/target?a=1');
    redirect_('bad path', '/x');

    expect(Artisan::call('seo-geo:redirects:nginx'))->toBe(0);

    expect(Artisan::output())
        ->toContain('location = "/old" { return 301 "/new$is_args$args"; }')
        ->toContain('location = "/en/loc" { return 302 "/en/dest$is_args$args"; }')
        ->toContain('location = "/it/loc" { return 302 "/it/dest$is_args$args"; }')
        ->toContain('location = "/q" { return 301 "/target?a=1"; }')
        ->toContain('Skipped /bad path')
        ->not->toContain('"/bad path"');
});

it('reads no redirects before the migrations, and caches nothing', function () {
    Schema::drop('redirects');

    expect(app(DatabaseRedirectSource::class)->rules())->toBe([])
        ->and(cache()->has(DatabaseRedirectSource::CACHE_KEY))->toBeFalse();
});
