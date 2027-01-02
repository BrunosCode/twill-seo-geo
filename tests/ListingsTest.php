<?php

use A17\Twill\Models\User;
use BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Models\NotFoundUrl;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

beforeEach(function () {
    migrateSeoGeo();
    User::unguard();
    $user = User::create(['name' => 'Editor', 'email' => 'editor@example.test', 'published' => true, 'role' => 'SUPERADMIN', 'registered_at' => now()]);
    User::reguard();
    $this->actingAs($user, 'twill_users');
});

it('lists the sitemap, the redirects and the 404s in the admin', function () {
    SitemapItem::create(['published' => true, 'sitemapable_type' => 'page', 'sitemapable_id' => 1, 'locale' => 'en', 'url' => 'http://localhost/en/hello']);
    Redirect::create(['published' => true, 'source' => '/old', 'destination' => '/new']);
    NotFoundUrl::create(['path' => '/missing', 'hits' => 3]);

    foreach (['sitemapItems' => 'http://localhost/en/hello', 'redirects' => '/old', 'notFoundUrls' => '/missing'] as $module => $value) {
        $rows = $this->getJson(route("admin.seo.{$module}.index"))->assertOk()->json('tableData');

        expect($rows)->toHaveCount(1)
            ->and(json_encode($rows[0], JSON_UNESCAPED_SLASHES))->toContain($value);
    }
});

it('creates, switches off, trashes and restores a redirect from the admin', function () {
    $this->postJson(route('admin.seo.redirects.store'), ['source' => '/old', 'destination' => '/new', 'destination_type' => 'path', 'status' => 301, 'published' => true])->assertSuccessful();

    $redirect = Redirect::query()->sole();
    $this->get('/old')->assertRedirect('/new');

    $this->putJson(route('admin.seo.redirects.publish'), ['id' => $redirect->id, 'active' => true])->assertOk();
    expect($redirect->refresh()->published)->toBeFalse();
    $this->get('/old')->assertNotFound();

    $this->deleteJson(route('admin.seo.redirects.destroy', [$redirect->id]))->assertOk();
    expect(Redirect::query()->count())->toBe(0);

    $this->putJson(route('admin.seo.redirects.restore'), ['id' => $redirect->id])->assertOk();
    expect(Redirect::query()->count())->toBe(1);
});
