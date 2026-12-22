<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

use ReflectionClass;

/**
 * The schema.org types of a model's pages, from its properties:
 *
 * - $structuredDataType: the type of every page (else WebPage);
 * - $structuredDataTypes: the types a record can pick in its SEO fields,
 *   $structuredDataType (or the first) being the default.
 */
final class PageTypes
{
    /**
     * The types a record can pick; empty when the model has one type.
     *
     * @param  object|class-string  $model
     * @return list<string>
     */
    public static function choices(object|string $model): array
    {
        $types = self::property($model, 'structuredDataTypes');

        return is_array($types) ? array_values(array_unique(array_filter($types, fn ($type) => is_string($type) && $type !== ''))) : [];
    }

    /**
     * The type of a page that picks nothing: $structuredDataType, else the
     * first choice, else WebPage.
     *
     * @param  object|class-string  $model
     */
    public static function default(object|string $model): string
    {
        $type = self::property($model, 'structuredDataType');

        return is_string($type) && $type !== '' ? $type : (self::choices($model)[0] ?? 'WebPage');
    }

    /**
     * The type of a page: the picked one when it is still a choice, else the default.
     *
     * @param  object|class-string  $model
     */
    public static function resolve(object|string $model, ?string $picked): string
    {
        return $picked !== null && in_array($picked, self::choices($model), true) ? $picked : self::default($model);
    }

    /** The property's declared value: read on the class, so an Eloquent model doesn't look for an attribute. */
    private static function property(object|string $model, string $name): mixed
    {
        if (! is_object($model) && ! class_exists($model)) {
            return null;
        }

        return (new ReflectionClass($model))->getDefaultProperties()[$name] ?? null;
    }
}
