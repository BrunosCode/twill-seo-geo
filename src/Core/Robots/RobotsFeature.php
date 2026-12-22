<?php

namespace BrunosCode\TwillSeoGeo\Core\Robots;

use BrunosCode\TwillSeoGeo\Core\Status\BaseFeature;
use BrunosCode\TwillSeoGeo\Core\Status\Check;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RobotsFeature extends BaseFeature
{
    public const ROUTE = 'seo-geo.robots';

    public function label(): string
    {
        return 'robots.txt';
    }

    public function checks(): array
    {
        $file = $this->option('file');

        return [
            Check::that(
                '/robots.txt is served by the package',
                $this->servedByPackage(),
                'Another route answers /robots.txt: remove it.',
            ),
            Check::that(
                'No static public/robots.txt',
                ! File::exists(public_path('robots.txt')),
                'The web server serves public/robots.txt before Laravel: delete the file.',
            ),
            Check::that(
                'robots.txt for indexable environments exists',
                is_string($file) && File::exists($file),
                'Create '.(is_string($file) ? $file : 'the file').' or set seo-geo.features.robots.file.',
            ),
            new Check(
                'AI crawlers closed out: '.($this->aiCrawlers()->disallowed() === [] ? 'none' : implode(', ', $this->aiCrawlers()->disallowed())),
                true,
            ),
            Check::that(
                'The robots.txt file leaves the AI crawlers to the package',
                $this->namedInFile() === [],
                'The file has groups for '.implode(', ', $this->namedInFile()).': remove them, or the package\'s, set in ai_crawlers.',
            ),
            Check::that(
                'Other environments send X-Robots-Tag: noindex',
                (bool) $this->option('noindex_header', true),
                'Set seo-geo.features.robots.noindex_header to true, or send the header from the web server.',
            ),
        ];
    }

    protected function deducedLinks(): array
    {
        return $this->servedByPackage() ? ['robots.txt' => $this->publicUrl(self::ROUTE)] : [];
    }

    private function aiCrawlers(): AiCrawlers
    {
        return new AiCrawlers((array) $this->option('ai_crawlers', []));
    }

    /** @return list<string> */
    private function namedInFile(): array
    {
        $file = $this->option('file');

        return is_string($file) && File::exists($file) ? $this->aiCrawlers()->namedIn(File::get($file)) : [];
    }

    private function servedByPackage(): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create('/robots.txt'));
        } catch (HttpException) {
            return false;
        }

        return $route->getName() === self::ROUTE;
    }
}
