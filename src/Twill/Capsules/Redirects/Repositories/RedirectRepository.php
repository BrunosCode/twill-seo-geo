<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\ModuleRepository;
use BrunosCode\LaravelSeoGeo\Redirects\DatabaseRedirectSource;
use BrunosCode\TwillSeoGeo\Redirects\RedirectTargets;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;

class RedirectRepository extends ModuleRepository
{
    /** The form field that chooses between a record and a fixed path; not a column. */
    public const DESTINATION_TYPE = 'destination_type';

    /** The form field with the fixed path of a linked redirect, kept in `destination`; not a column. */
    public const FALLBACK = 'fallback_destination';

    public function __construct(Redirect $model)
    {
        $this->model = $model;
    }

    /** A new redirect, with the source of ?source= (SEO → 404). */
    public function newInstance(): Redirect
    {
        $redirect = new Redirect;
        $source = request()->query('source');

        if (is_string($source) && $source !== '') {
            $redirect->source = $source;
        }

        return $redirect;
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        if (! $object instanceof Redirect) {
            return $fields;
        }

        $fields[self::DESTINATION_TYPE] = $object->isLinked() || ! $object->exists ? 'record' : 'path';
        $fields['browsers'][Redirect::TARGET_FIELD] = $object->isLinked() ? [$this->browserItem($object)] : [];
        $fields[self::FALLBACK] = $object->isLinked() ? $object->destination : null;

        return $fields;
    }

    /**
     * Keeps only the chosen destination: the record (with the locale of its
     * URL and the fallback path, used when the record has no URL) or the
     * fixed path.
     */
    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        $fields = parent::prepareFieldsBeforeSave($object, $fields);

        if (array_key_exists(self::DESTINATION_TYPE, $fields)) {
            $item = $fields['browsers'][Redirect::TARGET_FIELD][0] ?? null;

            if ($fields[self::DESTINATION_TYPE] === 'record' && is_array($item)) {
                $fields['redirectable_type'] = $item['endpointType'] ?? null;
                $fields['redirectable_id'] = $item['id'] ?? null;
                $fields['destination'] = ($fields[self::FALLBACK] ?? null) ?: null;
                $fields['locale'] = ($fields['locale'] ?? null) ?: null;
            } elseif ($fields[self::DESTINATION_TYPE] === 'path') {
                $fields['redirectable_type'] = null;
                $fields['redirectable_id'] = null;
                $fields['locale'] = null;
            }
        }

        unset($fields[self::DESTINATION_TYPE], $fields[self::FALLBACK]);

        return $fields;
    }

    /** @return array{id: int|string, name: string, edit: string|null, endpointType: string} */
    private function browserItem(Redirect $redirect): array
    {
        $target = app(RedirectTargets::class)->forType((string) $redirect->redirectable_type);
        $record = $redirect->redirectable;
        $title = $record?->getAttribute('title');

        return [
            'id' => (int) $redirect->redirectable_id,
            'name' => is_string($title) && $title !== '' ? $title : $redirect->destinationLabel(),
            'edit' => $target !== null ? moduleRoute($target['module'], (string) $target['route_prefix'], 'edit', [$redirect->redirectable_id]) : null,
            'endpointType' => (string) $redirect->redirectable_type,
        ];
    }

    // The bulk actions update with a query, without model events.

    public function afterUpdateBasic(TwillModelContract $object, array $fields): void
    {
        parent::afterUpdateBasic($object, $fields);
        DatabaseRedirectSource::forget();
    }

    public function afterDelete(TwillModelContract $object): void
    {
        parent::afterDelete($object);
        DatabaseRedirectSource::forget();
    }

    public function afterRestore(TwillModelContract $object): void
    {
        parent::afterRestore($object);
        DatabaseRedirectSource::forget();
    }
}
