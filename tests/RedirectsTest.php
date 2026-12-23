<?php

use A17\Twill\Services\Forms\Fields\Browser;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectProblems;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Http\Requests\RedirectRequest;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories\RedirectRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    Route::get('/{locale}/articles/{slug}', fn () => 'article');
    $this->repository = app(ArticleRepository::class);
});

function redirect_(string $source, string $destination, array $attributes = []): Redirect
{
    return Redirect::create($attributes + ['published' => true, 'source' => $source, 'destination' => $destination, 'status' => 301]);
}

function bothLocalesArticle(): array
{
    return [
        'published' => true,
        'title' => ['en' => 'Hello', 'it' => 'Ciao'],
        'languages' => [['value' => 'en', 'published' => true], ['value' => 'it', 'published' => true]],
    ];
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
        ->and($redirect->destination)->toBeNull()
        ->and($redirect->redirectable_id)->toBe($article->id)
        ->and($redirect->locale)->toBe('en');
    $this->get('/en/articles/hello')->assertRedirect('http://localhost/en/articles/hello-again');

    // Linked to the record: it follows the next URL without being updated.
    DB::table('article_translations')->where('locale', 'en')->update(['title' => 'Third']);
    $this->get('/en/articles/hello')->assertRedirect('http://localhost/en/articles/third');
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

    $fixed = redirect_('/campaign', '/en/articles/three'); // an editor's, to the URL about to change
    $this->repository->update($article->id, englishArticle('Four'));

    expect(Redirect::query()->orderBy('id')->get()->map->destinationLabel()->all())
        ->toBe(array_fill(0, 4, 'Article #1 · en')) // one, two, campaign, three
        ->and($fixed->fresh()->isLinked())->toBeTrue();
    $this->get('/campaign')->assertRedirect('http://localhost/en/articles/four');

    // Back to the first title: its redirect would hide the page.
    $this->repository->update($article->id, englishArticle('One'));

    expect(Redirect::query()->pluck('source')->all())->toBe(['/en/articles/two', '/campaign', '/en/articles/three', '/en/articles/four']);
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
        ->and($items[0]['name'])->toBe('/en/articles/hello → this page (en)')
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

function linkedTo(Model $article, string $source, array $attributes = []): Redirect
{
    return Redirect::create($attributes + [
        'published' => true,
        'source' => $source,
        'status' => 301,
        'redirectable_type' => $article->getMorphClass(),
        'redirectable_id' => $article->id,
    ]);
}

it('leads a linked redirect to the record URL in the right locale', function () {
    $article = $this->repository->create(bothLocalesArticle());

    linkedTo($article, '/promo'); // no locale: the default one
    linkedTo($article, '/promo-it', ['locale' => 'it']);
    linkedTo($article, '/it/old'); // the locale the source starts with
    linkedTo($article, '/old-everywhere', ['auto_prepend_locale' => true]);

    $this->get('/promo')->assertRedirect('http://localhost/en/articles/hello');
    $this->get('/promo-it')->assertRedirect('http://localhost/it/articles/ciao');
    $this->get('/it/old')->assertRedirect('http://localhost/it/articles/ciao');
    $this->get('/it/old-everywhere')->assertRedirect('http://localhost/it/articles/ciao');
});

it('answers 404 when the linked record has no URL, unless there is a fixed destination too', function () {
    $article = $this->repository->create(englishArticle('Hello'));
    linkedTo($article, '/gone');
    linkedTo($article, '/gone-with-fallback', ['destination' => '/fallback']);

    $this->repository->update($article->id, englishArticle('Hello', published: false));

    $this->get('/gone')->assertNotFound();
    $this->get('/gone-with-fallback')->assertRedirect('http://localhost/fallback');

    $checks = collect(app(FeatureRegistry::class)->get('redirects')->checks())->keyBy('label');
    expect($checks['Every redirect to a record finds its URL']->passed)->toBeFalse()
        ->and($checks['Every redirect to a record finds its URL']->detail)->toContain('/gone');
});

it('saves the destination chosen in the form', function () {
    $article = $this->repository->create(englishArticle('Hello'));
    $redirects = app(RedirectRepository::class);
    $browser = ['browsers' => [Redirect::TARGET_FIELD => [['id' => $article->id, 'endpointType' => $article->getMorphClass()]]]];

    $redirect = $redirects->create(['source' => '/a', 'destination' => '/stale', 'locale' => 'en', 'destination_type' => 'record', 'published' => true] + $browser);

    expect($redirect->isLinked())->toBeTrue()
        ->and($redirect->destination)->toBeNull()
        ->and($redirects->getFormFields($redirect)['fallback_destination'])->toBeNull()
        ->and($redirects->getFormFields($redirect)['destination_type'])->toBe('record')
        ->and($redirects->getFormFields($redirect)['browsers'][Redirect::TARGET_FIELD][0]['name'])->toBe('Hello');

    $redirects->update($redirect->id, ['source' => '/a', 'destination' => '/fixed', 'destination_type' => 'path', 'locale' => 'en'] + $browser);

    expect($redirect->fresh()->isLinked())->toBeFalse()
        ->and($redirect->fresh()->destination)->toBe('/fixed')
        ->and($redirect->fresh()->locale)->toBeNull();
});

it('keeps the fallback path of a linked redirect', function () {
    $article = $this->repository->create(englishArticle('Hello'));
    $redirects = app(RedirectRepository::class);
    $browser = ['browsers' => [Redirect::TARGET_FIELD => [['id' => $article->id, 'endpointType' => $article->getMorphClass()]]]];

    $redirect = $redirects->create(['source' => '/b', 'destination' => '/ignored', 'fallback_destination' => '/fallback', 'destination_type' => 'record', 'published' => true] + $browser);

    expect($redirect->isLinked())->toBeTrue()
        ->and($redirect->destination)->toBe('/fallback')
        ->and($redirects->getFormFields($redirect)['fallback_destination'])->toBe('/fallback');

    $this->repository->update($article->id, englishArticle('Hello', published: false));
    $this->get('/b')->assertRedirect('http://localhost/fallback');

    $redirects->update($redirect->id, ['source' => '/b', 'fallback_destination' => '', 'destination_type' => 'record'] + $browser);

    expect($redirect->fresh()->destination)->toBeNull();
});

it('rejects a fallback path that loops on the source', function () {
    $request = new RedirectRequest(['source' => '/c', 'destination_type' => 'record', 'fallback_destination' => '/c/', 'browsers' => [Redirect::TARGET_FIELD => [['id' => 1]]]]);

    expect(validator($request->all(), $request->rulesForCreate())->errors()->keys())->toBe(['fallback_destination']);

    $path = new RedirectRequest(['source' => '/c', 'destination_type' => 'path', 'destination' => '/d', 'fallback_destination' => '/c']);

    expect(validator($path->all(), $path->rulesForCreate())->passes())->toBeTrue();
});

it('writes linked redirects for nginx with the record URL of the moment', function () {
    $article = $this->repository->create(englishArticle('Hello'));
    linkedTo($article, '/promo');

    Artisan::call('seo-geo:redirects:nginx');

    expect(Artisan::output())->toContain('location = "/promo" { return 301 "/en/articles/hello$is_args$args"; }');
});
