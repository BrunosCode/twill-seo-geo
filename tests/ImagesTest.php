<?php

use A17\Twill\Models\Media;
use BrunosCode\TwillSeoGeo\Core\Images\ProvidesSeoImages;
use BrunosCode\TwillSeoGeo\Core\Images\SeoImage;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Images\RecordImages;
use BrunosCode\TwillSeoGeo\Meta\SeoPreview;
use BrunosCode\TwillSeoGeo\Sitemap\SitemapSync;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    config(['seo-geo.models' => [Article::class]]);
    $this->article = app(ArticleRepository::class)->create([
        'published' => true,
        'title' => ['en' => 'Hello'],
        'languages' => [['value' => 'en', 'published' => true]],
    ]);
});

function attachMedia(Article $article, string $role, string $file, string $alt = '', array $metadatas = []): Media
{
    $media = Media::create(['uuid' => "{$file}/{$file}.jpg", 'filename' => "{$file}.jpg", 'width' => 1200, 'height' => 800, 'alt_text' => $alt]);
    $article->medias()->attach($media->id, [
        'role' => $role, 'crop' => 'default', 'locale' => 'en', 'ratio' => 'default', 'metadatas' => json_encode($metadatas),
        'crop_x' => 0, 'crop_y' => 0, 'crop_w' => 1200, 'crop_h' => 800,
    ]);

    return $media;
}

/** @return array<string, string> source => alt */
function imagesOf(Article $article): array
{
    return collect(app(RecordImages::class)->of($article->fresh()))->mapWithKeys(fn (SeoImage $image) => [$image->source.' '.basename(parse_url($image->url, PHP_URL_PATH)) => $image->alt])->all();
}

it('lists the images of a record from its Twill medias, without the social image', function () {
    attachMedia($this->article, 'cover', 'one', 'A bottle');
    attachMedia($this->article, 'cover', 'two', '', ['altText' => 'Set on the field']);
    attachMedia($this->article, 'gallery', 'three');
    attachMedia($this->article, 'og_image', 'social');

    expect(imagesOf($this->article))->toBe([
        'cover one.jpg' => 'A bottle',
        'cover two.jpg' => 'Set on the field',
        'gallery three.jpg' => '',
    ]);
});

it('keeps the roles of $seoImageRoles, or takes the images the model lists', function () {
    $roles = new class extends Article
    {
        public $seoImageRoles = ['gallery'];
    };
    $listed = new class extends Article implements ProvidesSeoImages
    {
        public function seoImages(): array
        {
            return [new SeoImage('https://cdn.example.test/a.jpg', 'A')];
        }
    };
    // The medias are attached to the subclass: its morph type is its own.
    $article = $roles::query()->find($this->article->id);
    attachMedia($article, 'cover', 'one');
    attachMedia($article, 'gallery', 'two');

    expect(collect(app(RecordImages::class)->of($article->fresh()))->pluck('source')->all())->toBe(['gallery'])
        ->and(app(RecordImages::class)->of(new $listed))->toEqual([new SeoImage('https://cdn.example.test/a.jpg', 'A')]);
});

it('lists the images of each page in the sitemap', function () {
    attachMedia($this->article, 'cover', 'one', 'A bottle');
    app(SitemapSync::class)->sync($this->article->fresh());

    $xml = $this->get('/sitemap-en.xml')->assertOk()->getContent();

    expect(SitemapItem::query()->first()->images)->toHaveCount(1)
        ->and($xml)->toContain('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"')
        ->toContain('<image:image>')
        ->toMatch('#<image:loc>[^<]*one\.jpg[^<]*</image:loc>#');

    config(['seo-geo.features.images.sitemap' => false]);

    expect($this->get('/sitemap-en.xml')->getContent())->not->toContain('<image:image>');
});

it('checks the alt text of the images in use', function () {
    attachMedia($this->article, 'cover', 'with-alt', 'A bottle');
    attachMedia($this->article, 'cover', 'on-the-field', '', ['altText' => ['en' => 'Set', 'it' => '']]);
    attachMedia($this->article, 'cover', 'missing');
    attachMedia($this->article, 'og_image', 'social');
    Media::create(['uuid' => 'unused/unused.jpg', 'filename' => 'unused.jpg', 'width' => 1, 'height' => 1]);

    $feature = app(FeatureRegistry::class)->get('images');
    $checks = collect($feature->checks())->keyBy('label');

    expect($checks['Every image in use has an alt text']->passed)->toBeFalse()
        ->and($checks['Every image in use has an alt text']->detail)->toStartWith('1 without: missing.jpg.')
        ->and($checks['The sitemap lists the images of each page']->passed)->toBeTrue()
        ->and($feature->modelSummary(Article::class))->toBe('Every role but og_image, and the blocks');
});

it('advises on the images without alt text in the SEO accordion', function () {
    attachMedia($this->article, 'cover', 'one', 'A bottle');
    attachMedia($this->article, 'gallery', 'two');

    $advice = collect(app(SeoPreview::class)->for($this->article->fresh())[0]['advice'])->pluck('message');

    expect($advice)->toContain('1 of 2 images without alt text (gallery): screen readers and search engines read it.');
});
