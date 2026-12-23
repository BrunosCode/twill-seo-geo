<?php

namespace BrunosCode\TwillSeoGeo\Llms;

use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Head\SiteDefaults;
use BrunosCode\TwillSeoGeo\Core\Llms\LlmsSource;
use BrunosCode\TwillSeoGeo\Core\Llms\LlmsTxt;
use BrunosCode\TwillSeoGeo\Core\Llms\Markdown;
use BrunosCode\TwillSeoGeo\Core\Llms\MarkdownPage;
use BrunosCode\TwillSeoGeo\Core\Llms\ProvidesMarkdown;
use BrunosCode\TwillSeoGeo\Twill\Capsules\SitemapItems\Models\SitemapItem;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * /llms.txt and the Markdown versions from the published sitemap_items:
 * the pages of the sitemap, in one locale, a section per model. The links
 * are cached until a sitemap URL changes (a record saved, published,
 * deleted...); the summary is read on every request, so a change in the
 * settings shows at once.
 */
class DatabaseLlmsSource implements LlmsSource
{
    public const CACHE_KEY = 'seo-geo.llms';

    public function __construct(private readonly SiteDefaults $site) {}

    public function llmsTxt(): string
    {
        $llms = $this->site->llms();

        return LlmsTxt::render(
            $this->site->siteName() ?? (string) config('app.name'),
            $llms['summary'] ?? null,
            $llms['details'] ?? null,
            $this->sections(),
        );
    }

    public function markdown(string $path): ?MarkdownPage
    {
        if (! Schema::hasTable('sitemap_items')) {
            return null;
        }

        $base = rtrim((string) config('app.url'), '/');
        $url = $base.($path === '/' ? '' : '/'.trim($path, '/'));

        /** @var SitemapItem|null $item */
        $item = SitemapItem::query()->where('published', true)->whereIn('url', [$url, $url.'/'])->first();
        $record = $item !== null ? $this->record($item->sitemapable_type, $item->sitemapable_id) : null;

        if ($item === null || $record === null) {
            return null;
        }

        return $this->inLocale($item->locale, function () use ($item, $record) {
            $seo = $record instanceof ProvidesSeoData ? $record->seoData() : null;

            return new MarkdownPage(
                Markdown::document(
                    $seo->name ?? $seo->title ?? $item->url,
                    $seo?->description,
                    $record instanceof ProvidesMarkdown ? $record->toMarkdown() : null,
                    $item->url,
                ),
                $item->url,
            );
        });
    }

    /** The section of a model's pages: its $llmsSection, else its name in the plural; null: left out. */
    public static function sectionOf(string $model): ?string
    {
        $section = class_exists($model) ? ((new ReflectionClass($model))->getDefaultProperties()['llmsSection'] ?? null) : null;

        if ($section === false) {
            return null;
        }

        return is_string($section) && $section !== '' ? $section : Str::headline(Str::plural(class_basename($model)));
    }

    /** The locale of /llms.txt: seo-geo.features.llms.locale, else app.locale. */
    public static function locale(): string
    {
        return (string) (config('seo-geo.features.llms.locale') ?? config('app.locale'));
    }

    public static function forget(): void
    {
        self::cache()->forget(self::CACHE_KEY);
    }

    /** @return array<string, list<array{title: string, url: string, description: string|null}>> */
    protected function sections(): array
    {
        $sections = self::cache()->get(self::CACHE_KEY);

        if (! is_array($sections)) {
            // Before the migrations: nothing to cache, look again next time.
            if (! Schema::hasTable('sitemap_items')) {
                return [];
            }

            $sections = $this->inLocale(self::locale(), fn () => $this->readSections(self::locale()));
            self::cache()->forever(self::CACHE_KEY, $sections);
        }

        return $sections;
    }

    /** @return array<string, list<array{title: string, url: string, description: string|null}>> */
    protected function readSections(string $locale): array
    {
        $markdown = (bool) config('seo-geo.features.llms.markdown_pages', true);
        $items = SitemapItem::query()->where('published', true)->where('locale', $locale)->orderBy('id')->get();
        $models = array_values((array) config('seo-geo.models', []));
        $sections = [];

        // The sections in the order of seo-geo.models, the other types after.
        $types = $items->pluck('sitemapable_type')->unique()
            ->sortBy(fn (string $type) => ($index = array_search($this->className($type), $models, true)) === false ? PHP_INT_MAX : $index);

        foreach ($types as $type) {
            $class = $this->className($type);
            $section = $class !== null ? self::sectionOf($class) : null;

            if ($class === null || $section === null) {
                continue;
            }

            $typeItems = $items->where('sitemapable_type', $type);
            $records = $class::query()->whereIn((new $class)->getKeyName(), $typeItems->pluck('sitemapable_id'))->get()->keyBy(fn (Model $record) => $record->getKey());

            foreach ($typeItems as $item) {
                $record = $records->get($item->sitemapable_id);
                $seo = $record instanceof ProvidesSeoData ? $record->seoData() : null;

                $sections[$section][] = [
                    'title' => $seo->name ?? $seo->title ?? $item->url,
                    'url' => $markdown ? Markdown::urlFor($item->url) : $item->url,
                    'description' => $seo?->description,
                ];
            }
        }

        return $sections;
    }

    private function record(string $type, int|string $id): ?Model
    {
        $class = $this->className($type);

        return $class !== null ? $class::query()->find($id) : null;
    }

    /** @return class-string<Model>|null */
    private function className(string $type): ?string
    {
        $class = Relation::getMorphedModel($type) ?? $type;

        return class_exists($class) && is_subclass_of($class, Model::class) ? $class : null;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function inLocale(string $locale, callable $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    private static function cache(): Repository
    {
        return Cache::store(config('seo-geo.features.llms.cache_store'));
    }
}
