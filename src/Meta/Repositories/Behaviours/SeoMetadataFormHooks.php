<?php

namespace BrunosCode\TwillSeoGeo\Meta\Repositories\Behaviours;

use A17\Twill\Models\Contracts\TwillModelContract;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use BrunosCode\TwillSeoGeo\Meta\Repositories\MetadataRepository;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;
use LogicException;

/**
 * The repository hooks of HandleSeoMetadata. Do not use this trait directly:
 * nested in HandleSeoMetadata, its hooks run after the repository's own
 * traits, HandleTranslations included, whatever order they are listed in.
 *
 * @internal
 */
trait SeoMetadataFormHooks
{
    /**
     * The metadata[...] fields are not the model's: without this, a model with
     * $guarded = [] (or a seeder, which unguards) would write them as columns.
     * afterSaveOriginalData still gets them, from the fields as sent.
     */
    public function prepareFieldsBeforeCreateSeoMetadataFormHooks(array $fields): array
    {
        foreach (array_keys($fields) as $key) {
            if (is_string($key) && str_starts_with($key, 'metadata[')) {
                unset($fields[$key]);
            }
        }

        return $fields;
    }

    public function prepareFieldsBeforeSaveSeoMetadataFormHooks(?TwillModelContract $object, array $fields): array
    {
        return $this->prepareFieldsBeforeCreateSeoMetadataFormHooks($fields);
    }

    /**
     * Runs on the fields as the form sent them: by afterSave, HandleTranslations
     * has already removed the model's `languages`.
     */
    public function afterSaveOriginalDataSeoMetadataFormHooks(TwillModelContract $object, array $fields): void
    {
        $metadataFields = $this->seoMetadataFields($fields);

        // A form without the SEO fieldset leaves the metadata alone.
        if ($metadataFields === []) {
            return;
        }

        // The metadata translations are active in the same languages as the model.
        if (isset($fields['languages'])) {
            $metadataFields['languages'] = $fields['languages'];
        }

        $relation = $this->seoMetadataRelation($object);
        $metadata = $relation->first() ?? $relation->create();

        app(MetadataRepository::class)->update($metadata->getKey(), $this->withSeoMetadataDefaults($object, $metadataFields));
    }

    /**
     * Runs after getFormFieldsHandleTranslations, which rebuilds
     * $fields['translations'] and would drop the SEO translations.
     */
    public function getFormFieldsSeoMetadataFormHooks(TwillModelContract $object, array $fields): array
    {
        $metadata = $this->seoMetadataRelation($object)->with('translations')->first();

        $fields['metadata'] = $this->withSeoMetadataDefaults(
            $object,
            $metadata instanceof Metadata ? $metadata->only(Metadata::UNTRANSLATED) : [],
        );

        if (! $metadata instanceof Metadata) {
            return $fields;
        }

        foreach ($metadata->translations as $translation) {
            foreach ($metadata->getTranslatedAttributes() as $attribute) {
                $fields['translations']["metadata[{$attribute}]"][$translation->locale] = $translation->{$attribute};
            }
        }

        return $fields;
    }

    /**
     * The model's metadata() relation, from HasSeoMetadata.
     */
    protected function seoMetadataRelation(TwillModelContract $object): MorphOne
    {
        $relation = method_exists($object, 'metadata') ? $object->metadata() : null;

        if (! $relation instanceof MorphOne) {
            throw new LogicException($object::class.' must use '.HasSeoMetadata::class.' to save its SEO fields.');
        }

        return $relation;
    }

    /**
     * The metadata[...] fields of the form, keyed by column.
     *
     * @return array<string, mixed>
     */
    protected function seoMetadataFields(array $fields): array
    {
        $metadataFields = [];

        foreach ($fields as $key => $value) {
            if (is_string($key) && preg_match('/^metadata\[([^\]]+)\]$/', $key, $matches)) {
                $metadataFields[$matches[1]] = $value;
            }
        }

        return $metadataFields;
    }

    /**
     * Fills an empty og_type or card_type from the model's metadataDefaultOgType
     * or metadataDefaultCardType property, as twill-metadata does.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    protected function withSeoMetadataDefaults(TwillModelContract $object, array $fields): array
    {
        foreach (['og_type', 'card_type'] as $field) {
            $property = 'metadataDefault'.Str::studly($field);

            if (empty($fields[$field]) && isset($object->{$property})) {
                $fields[$field] = $object->{$property};
            }
        }

        return $fields;
    }
}
