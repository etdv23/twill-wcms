<?php

namespace Etdv\Wcms\Twill\Repositories\Behaviours;

use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Etdv\Wcms\Twill\Models\Metadata;
use Illuminate\Database\Eloquent\Model;

/**
 * Save only submitted keys and locales so a partial form update preserves omitted values.
 */
trait HandleMetadata
{
    public function afterSaveOriginalDataHandleMetadata(TwillModelContract $object, array $fields): void
    {
        if (! method_exists($object, 'getMetadataModel')) {
            return;
        }

        $rows = $this->metadataRows($object, $fields);

        if ($rows !== []) {
            $object->getMetadataModel()::upsert($rows, ['object_id', 'locale', 'meta_key'], ['meta_value', 'updated_at']);
            $object->unsetRelation('metadata');
        }
    }

    public function getFormFieldsHandleMetadata(TwillModelContract $object, array $fields): array
    {
        if (! method_exists($object, 'getMetadataModel')) {
            return $fields;
        }

        $declared = $this->metadataDeclarations($object);

        foreach ($object->metadata as $meta) {
            $field = $declared[$meta->meta_key] ?? null;

            if ($field === null) {
                continue;
            }

            if ($field->translated && $meta->locale !== Metadata::UNTRANSLATED_LOCALE) {
                $fields[$field->key][$meta->locale] = $field->fromStorage($meta->meta_value);
            } elseif (! $field->translated && $meta->locale === Metadata::UNTRANSLATED_LOCALE) {
                $fields[$field->key] = $field->fromStorage($meta->meta_value);
            }
        }

        return $fields;
    }

    /**
     * Previews and restored revisions show the metadata in the submitted or stored payload, and the stored
     * values of everything that payload omits.
     */
    public function hydrateHandleMetadata(TwillModelContract $object, array $fields): TwillModelContract
    {
        if (! method_exists($object, 'getMetadataModel')) {
            return $object;
        }

        $model = $object->getMetadataModel();
        $submitted = collect($this->metadataRows($object, $fields))->map(fn (array $row): Metadata => new $model($row));
        $replaced = $submitted->map(fn (Metadata $meta): string => $meta->meta_key."\0".$meta->locale)->all();
        $kept = $object->getKey() !== null
            ? $object->metadata()->get()->reject(fn (Metadata $meta): bool => in_array($meta->meta_key."\0".$meta->locale, $replaced, true))
            : collect();

        $object->setRelation('metadata', $kept->concat($submitted)->values());

        return $object;
    }

    /**
     * @return array<string, MetadataField>
     */
    protected function metadataDeclarations(TwillModelContract $object): array
    {
        return $object instanceof Model ? app(MetadataRegistry::class)->for($object) : [];
    }

    /**
     * Rows for the declared keys present in the fields; translated keys keep configured locales only.
     *
     * @param  array<string, mixed>  $fields
     * @return list<array{object_id: mixed, locale: string, meta_key: string, meta_value: string|null}>
     */
    private function metadataRows(TwillModelContract $object, array $fields): array
    {
        $locales = getLocales();
        $rows = [];

        foreach ($this->metadataDeclarations($object) as $key => $field) {
            if (! array_key_exists($key, $fields)) {
                continue;
            }

            $values = $field->translated
                ? array_intersect_key(is_array($fields[$key]) ? $fields[$key] : [], array_flip($locales))
                : [Metadata::UNTRANSLATED_LOCALE => $fields[$key]];

            foreach ($values as $locale => $value) {
                $rows[] = [
                    'object_id' => $object->getKey(),
                    'locale' => (string) $locale,
                    'meta_key' => $key,
                    'meta_value' => $field->toStorage($value),
                ];
            }
        }

        return $rows;
    }
}
