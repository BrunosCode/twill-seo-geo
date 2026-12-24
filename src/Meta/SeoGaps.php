<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use A17\Twill\Models\Behaviors\HasTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The SEO fields an editor left empty, per record and locale: what the
 * listing column shows and the quick filter and the checklist count.
 *
 * The fields are those of `seo-geo.features.meta.required`. A field counts as
 * empty when the editor didn't write it, even if a fallback fills the page
 * (the title falls back to the record's title): the point is the editor's work.
 * A translated record is checked in the locales it is active in, any other
 * record in the default locale.
 */
class SeoGaps
{
    /** The fields that can be required, with the name the listing shows. */
    public const FIELDS = [
        'title' => 'title',
        'description' => 'description',
        'og_title' => 'social title',
        'og_description' => 'social description',
        'canonical_url' => 'canonical',
        'og_image' => 'social image',
    ];

    /** @return list<string> */
    public function fields(): array
    {
        $fields = (array) config('seo-geo.features.meta.required', ['title', 'description']);

        return array_values(array_filter($fields, fn ($field) => is_string($field) && isset(self::FIELDS[$field])));
    }

    /**
     * The empty fields of a record, per locale; empty when nothing is missing.
     *
     * @return array<string, list<string>>
     */
    public function of(Model $record): array
    {
        $fields = $this->fields();

        if ($fields === [] || ! method_exists($record, 'metadata')) {
            return [];
        }

        $translations = $record->getRelationValue('metadata')?->getRelationValue('translations')?->keyBy('locale');
        $gaps = [];

        foreach ($this->localesOf($record) as $locale) {
            $missing = array_values(array_filter($fields, function (string $field) use ($record, $translations, $locale) {
                if ($field === 'og_image') {
                    return ! $this->hasSocialImage($record);
                }

                $value = $translations?->get($locale)?->getAttribute($field);

                return ! is_string($value) || trim($value) === '';
            }));

            if ($missing !== []) {
                $gaps[$locale] = $missing;
            }
        }

        return $gaps;
    }

    /** "en: title, description · it: description", or "Complete". */
    public function describe(Model $record): string
    {
        $gaps = $this->of($record);

        if ($gaps === []) {
            return 'Complete';
        }

        return collect($gaps)
            ->map(fn (array $fields, string $locale) => $locale.': '.implode(', ', array_map(fn ($field) => self::FIELDS[$field], $fields)))
            ->implode(' · ');
    }

    /**
     * Narrows a query of a model with HasSeoMetadata to the records with an
     * empty field, with the same rule as of().
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function incomplete(Builder $query): Builder
    {
        $fields = $this->fields();

        if ($fields === []) {
            return $query->whereRaw('1 = 0');
        }

        $translated = $this->isTranslated($query->getModel());

        return $query->where(function (Builder $query) use ($fields, $translated) {
            foreach ($translated ? $this->siteLocales() : [$this->defaultLocale()] as $locale) {
                $query->orWhere(function (Builder $query) use ($fields, $translated, $locale) {
                    if ($translated) {
                        $query->whereHas('translations', fn (Builder $query) => $query->where('locale', $locale)->where('active', true));
                    }

                    $query->where(function (Builder $query) use ($fields, $locale) {
                        foreach ($fields as $field) {
                            if ($field === 'og_image') {
                                $query->orWhereDoesntHave('medias', fn (Builder $query) => $query->getQuery()->where($this->mediablesTable().'.role', 'og_image'));
                            } else {
                                $query->orWhereDoesntHave('metadata.translations', fn (Builder $query) => $query
                                    ->where('locale', $locale)
                                    ->whereNotNull($field)
                                    ->where($field, '!=', ''));
                            }
                        }
                    });
                });
            }
        });
    }

    /**
     * How many published records of a model have an empty field, out of how
     * many published records.
     *
     * @param  class-string<Model>  $model
     * @return array{0: int, 1: int}
     */
    public function count(string $model): array
    {
        $query = $model::query();

        if (method_exists($model, 'scopePublished')) {
            $query->scopes('published');
        }

        return [$this->incomplete(clone $query)->count(), $query->count()];
    }

    /** @return list<string> */
    protected function localesOf(Model $record): array
    {
        if (! $this->isTranslated($record)) {
            return [$this->defaultLocale()];
        }

        return $record->getRelationValue('translations')
            ->filter(fn (Model $translation) => (bool) $translation->getAttribute('active'))
            ->pluck('locale')
            ->map(fn ($locale) => (string) $locale)
            ->values()
            ->all();
    }

    protected function hasSocialImage(Model $record): bool
    {
        return method_exists($record, 'medias')
            && $record->medias()->wherePivot('role', 'og_image')->exists();
    }

    protected function isTranslated(Model $model): bool
    {
        return in_array(HasTranslation::class, class_uses_recursive($model), true);
    }

    /** @return list<string> */
    protected function siteLocales(): array
    {
        return array_values(array_map('strval', getLocales()));
    }

    protected function defaultLocale(): string
    {
        return (string) config('app.locale');
    }

    protected function mediablesTable(): string
    {
        return (string) config('twill.mediables_table', 'twill_mediables');
    }
}
