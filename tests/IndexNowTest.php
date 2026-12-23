<?php

namespace BrunosCode\TwillSeoGeo\Tests;

use BrunosCode\TwillSeoGeo\Core\IndexNow\IndexNow;
use BrunosCode\TwillSeoGeo\Core\IndexNow\PendingUrls;
use BrunosCode\TwillSeoGeo\Core\IndexNow\SubmitUrls;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/** IndexNow on: the key file and the terminating callback are registered at boot. */
class IndexNowTest extends TestCase
{
    private const KEY = 'a1b2c3d4e5f60718293a4b5c6d7e8f90';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('seo-geo.features.indexnow.enabled', true);
        $app['config']->set('seo-geo.features.indexnow.key', self::KEY);
        $app['config']->set('seo-geo.features.indexnow.environments', ['testing']);
        $app['config']->set('seo-geo.models', [Article::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->assertSuccessful();
        createArticlesTables();
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
    }

    private function article(string $title = 'Hello'): Article
    {
        return app(ArticleRepository::class)->create([
            'published' => true,
            'title' => ['en' => $title],
            'languages' => [['value' => 'en', 'published' => true]],
        ]);
    }

    /** @return list<list<string>> The URL lists submitted. */
    private function submitted(): array
    {
        return Http::recorded()->map(fn (array $pair) => $pair[0]['urlList'])->values()->all();
    }

    public function test_validates_the_key(): void
    {
        $this->assertTrue(IndexNow::isValidKey(self::KEY));
        $this->assertTrue(IndexNow::isValidKey('abc-1234'));
        $this->assertFalse(IndexNow::isValidKey('short'));
        $this->assertFalse(IndexNow::isValidKey('has spaces in it'));
        $this->assertFalse(IndexNow::isValidKey(null));
    }

    public function test_serves_the_key_file(): void
    {
        $this->get('/'.self::KEY.'.txt')->assertOk()->assertContent(self::KEY);
    }

    public function test_submits_the_urls_per_host_and_keeps_the_last_answer(): void
    {
        $statuses = app(IndexNow::class)->submit(['https://www.example.test/a', 'https://www.example.test/b', 'https://shop.example.test/c', 'https://www.example.test/a']);

        $this->assertSame([202, 202], $statuses);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.indexnow.org/indexnow' && $request->data() === [
            'host' => 'www.example.test',
            'key' => self::KEY,
            'keyLocation' => 'https://www.example.test/'.self::KEY.'.txt',
            'urlList' => ['https://www.example.test/a', 'https://www.example.test/b'],
        ]);
        $this->assertSame(['status' => 202, 'urls' => 1], array_intersect_key(Cache::get(IndexNow::LAST_SUBMISSION), ['status' => 0, 'urls' => 0]));
    }

    public function test_submits_the_sitemap_changes_once_the_request_ends(): void
    {
        $article = $this->article();
        $this->assertSame([], $this->submitted());

        app()->terminate();
        $this->assertSame([['http://localhost/en/articles/hello']], $this->submitted());

        app(ArticleRepository::class)->update($article->id, ['title' => ['en' => 'Renamed'], 'languages' => [['value' => 'en', 'published' => true]]]);
        app(PendingUrls::class)->flush();
        $this->assertSame(['http://localhost/en/articles/renamed', 'http://localhost/en/articles/hello'], $this->submitted()[1]);

        app(ArticleRepository::class)->update($article->id, ['published' => false]);
        app(PendingUrls::class)->flush();
        $this->assertSame(['http://localhost/en/articles/renamed'], $this->submitted()[2]);
    }

    public function test_submits_nothing_from_another_environment(): void
    {
        config(['seo-geo.features.indexnow.environments' => ['production']]);
        $this->article();
        app()->terminate();

        Http::assertNothingSent();
    }

    public function test_queues_the_submission_on_a_connection(): void
    {
        Queue::fake();
        config(['seo-geo.features.indexnow.queue_connection' => 'redis', 'seo-geo.features.indexnow.queue' => 'seo']);
        $this->article();
        app(PendingUrls::class)->flush();

        Queue::assertPushedOn('seo', SubmitUrls::class, fn (SubmitUrls $job) => $job->urls === ['http://localhost/en/articles/hello'] && $job->connection === 'redis');
        Http::assertNothingSent();
    }

    public function test_submits_by_hand_from_the_command(): void
    {
        $this->article('One');
        $this->article('Two');

        $this->artisan('seo-geo:indexnow', ['--all' => true])->expectsOutput('2 URLs submitted, HTTP 202.')->assertSuccessful();
        $this->artisan('seo-geo:indexnow', ['urls' => ['http://localhost/x']])->assertSuccessful();
        $this->artisan('seo-geo:indexnow')->assertFailed();
    }

    public function test_checks_the_key_and_the_last_submission(): void
    {
        app(IndexNow::class)->submit(['http://localhost/a']);
        app()->forgetInstance(FeatureRegistry::class);
        $feature = app(FeatureRegistry::class)->get('indexnow');
        $checks = collect($feature->checks())->keyBy('label');

        $this->assertTrue($checks['The key is set']->passed);
        $this->assertTrue($checks['/{key}.txt is served by the package']->passed);
        $this->assertTrue($checks['Submits from: testing (this one included)']->passed);
        $this->assertSame(['Key file' => 'http://localhost/'.self::KEY.'.txt'], $feature->links());
        $this->assertTrue(collect($checks)->contains(fn ($check) => str_starts_with($check->label, 'Last submission: 1 URLs on') && $check->passed));
    }
}
