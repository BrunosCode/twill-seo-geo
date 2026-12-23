<?php

namespace BrunosCode\TwillSeoGeo\Llms;

use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Llms\Markdown;
use BrunosCode\TwillSeoGeo\Core\Llms\ProvidesMarkdown;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** /llms.txt, the map of the site for AI assistants, and the Markdown versions of the pages. */
class LlmsFeature extends BaseFeature
{
    public const ROUTE = 'seo-geo.llms';

    public function label(): string
    {
        return 'llms.txt';
    }

    public function checks(): array
    {
        $sitemap = app(FeatureRegistry::class)->isEnabled('sitemap');

        return [
            Check::that('The sitemap is enabled (llms.txt lists its URLs)', $sitemap, 'Enable seo-geo.features.sitemap.'),
            Check::that('/llms.txt is served by the package', $this->servedByPackage(), 'Another route answers /llms.txt: remove it.'),
            Check::that(
                'No static public/llms.txt',
                ! File::exists(public_path('llms.txt')),
                'The web server serves public/llms.txt before Laravel: delete the file.',
            ),
            Check::that(
                'The site has a summary',
                filled(app(SiteDefaults::class)->llms()['summary'] ?? null),
                'Write it in SEO → Settings (or seo-geo.features.llms.summary): the first line AI assistants read.',
            ),
            Check::that(
                'llms.txt lists pages in '.DatabaseLlmsSource::locale(),
                $sitemap && $this->firstItem() !== null,
                'Run php artisan seo-geo:sitemap:sync, or set seo-geo.features.llms.locale.',
            ),
            new Check('Markdown versions of the pages: '.($this->option('markdown_pages', true) ? 'on (URL + .md)' : 'off'), true),
        ];
    }

    protected function deducedLinks(): array
    {
        if (! $this->servedByPackage()) {
            return [];
        }

        $links = ['llms.txt' => $this->publicUrl(self::ROUTE)];

        if ($this->option('markdown_pages', true) && ($item = $this->firstItem()) !== null) {
            $links['A page in Markdown'] = Markdown::urlFor($item->url);
        }

        return $links;
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        return [
            Check::that(
                'Model implements Linkable (listed in llms.txt)',
                is_subclass_of($model, Linkable::class),
                'Implement '.Linkable::class.' on '.$model.'.',
            ),
            Check::that(
                'Model implements ProvidesMarkdown (the body of its Markdown version)',
                is_subclass_of($model, ProvidesMarkdown::class),
                'Without it, the Markdown version has the title and the description only.',
            ),
        ];
    }

    public function modelSummary(string $model): ?string
    {
        if (! is_subclass_of($model, Linkable::class)) {
            return null;
        }

        $section = DatabaseLlmsSource::sectionOf($model);

        return $section === null ? 'Left out ($llmsSection = false)' : 'Section: '.$section;
    }

    private function firstItem(): ?SitemapItem
    {
        if (! Schema::hasTable('sitemap_items')) {
            return null;
        }

        return SitemapItem::query()->where('published', true)->where('locale', DatabaseLlmsSource::locale())->orderBy('id')->first();
    }

    private function servedByPackage(): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create('/llms.txt'));
        } catch (HttpException) {
            return false;
        }

        return $route->getName() === self::ROUTE;
    }
}
