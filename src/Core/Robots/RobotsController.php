<?php

namespace BrunosCode\TwillSeoGeo\Core\Robots;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Serves /robots.txt: the project's file where the site may be indexed,
 * a disallow-all everywhere else, so a staging site never reaches search results.
 */
class RobotsController
{
    public const DISALLOW_ALL = "User-agent: *\nDisallow: /\n";

    public function __invoke(): Response
    {
        $config = config('seo-geo.features.robots', []);

        if (! app()->environment($config['indexable_environments'] ?? ['production'])) {
            return $this->text(self::DISALLOW_ALL);
        }

        $file = $config['file'] ?? null;

        // Without its file, an indexable site answers 404, which crawlers read
        // as "no rules": guessing rules here could deindex the site.
        // The SEO checklist flags the missing file.
        abort_unless(is_string($file) && File::exists($file), 404);

        return $this->text(File::get($file));
    }

    private function text(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
