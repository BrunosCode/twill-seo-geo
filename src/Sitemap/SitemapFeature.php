<?php

namespace BrunosCode\TwillSeoGeo\Sitemap;

use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\Sitemap\SitemapController;
use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use BrunosCode\TwillSeoGeo\Sitemap\Repositories\Behaviours\HandleSitemap;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** /sitemap.xml from the URLs of the Linkable records, kept in sitemap_items. */
class SitemapFeature extends BaseFeature
{
    public function label(): string
    {
        return 'Sitemap';
    }

    public function checks(): array
    {
        $tableExists = Schema::hasTable('sitemap_items');

        return [
            Check::that('The sitemap_items table exists', $tableExists, 'Run the migrations.'),
            Check::that('/sitemap.xml is served by the package', $this->servedByPackage(), 'Another route answers /sitemap.xml: remove it.'),
            Check::that(
                'No static public/sitemap.xml',
                ! File::exists(public_path('sitemap.xml')),
                'The web server serves public/sitemap.xml before Laravel: delete the file.',
            ),
            Check::that(
                'The sitemap has URLs',
                $tableExists && SitemapItem::query()->where('published', true)->exists(),
                'Run php artisan seo-geo:sitemap:sync.',
            ),
        ];
    }

    protected function deducedLinks(): array
    {
        return $this->servedByPackage() ? ['sitemap.xml' => $this->publicUrl(SitemapController::INDEX_ROUTE)] : [];
    }

    public function appliesToModels(): bool
    {
        return true;
    }

    public function modelChecks(string $model): array
    {
        $repository = Str::replaceLast('\\Models\\', '\\Repositories\\', $model).'Repository';

        return [
            Check::that(
                'Model implements Linkable',
                is_subclass_of($model, Linkable::class),
                'Implement '.Linkable::class.' on '.$model.'.',
            ),
            Check::that(
                'Repository uses HandleSitemap',
                class_exists($repository) && in_array(HandleSitemap::class, class_uses_recursive($repository), true),
                class_exists($repository)
                    ? 'Add '.HandleSitemap::class.' to '.$repository.'.'
                    : 'Repository '.$repository.' not found.',
            ),
        ];
    }

    private function servedByPackage(): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create('/sitemap.xml'));
        } catch (HttpException) {
            return false;
        }

        return $route->getName() === SitemapController::INDEX_ROUTE;
    }
}
