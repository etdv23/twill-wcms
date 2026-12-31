<?php

namespace Etdv\Wcms\Twill\Models\Behaviors;

use Etdv\Wcms\Twill\Metadata\MetadataField;
use Etdv\Wcms\Twill\Metadata\MetadataRegistry;
use Etdv\Wcms\Twill\Models\Metadata;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Rows live in the `{Model}Metadata` model next to the entity, or a parent entity's, unless the model sets
 * a `protected string $metadataModel` property.
 */
trait HasMetadata
{
    /**
     * @return HasMany<Metadata, $this>
     */
    public function metadata(): HasMany
    {
        return $this->hasMany($this->getMetadataModel(), 'object_id');
    }

    /**
     * @return class-string<Metadata>
     */
    public function getMetadataModel(): string
    {
        if (property_exists($this, 'metadataModel') && is_string($this->metadataModel)) {
            return $this->metadataModel;
        }

        foreach ([static::class, ...array_values(class_parents($this) ?: [])] as $class) {
            $candidate = $class.'Metadata';

            if (is_subclass_of($candidate, Metadata::class)) {
                return $candidate;
            }
        }

        throw new LogicException(sprintf('No metadata model found for [%s]; set its $metadataModel property.', static::class));
    }

    /**
     * @return array<string, MetadataField>
     */
    public function metadataFields(): array
    {
        return app(MetadataRegistry::class)->for($this);
    }

    /**
     * A declared key's value in its declared type, or null when it is unset or undeclared.
     *
     * Translated keys read the given locale (default: the current one); untranslated keys ignore it.
     */
    public function metadataValue(string $key, ?string $locale = null): mixed
    {
        $field = $this->metadataFields()[$key] ?? null;

        return $field === null ? null : $this->readMetadata($field, $locale ?? app()->getLocale());
    }

    /**
     * Every declared key's value for a locale (default: the current one), keyed by metadata key.
     *
     * @return array<string, mixed>
     */
    public function metadataValues(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return array_map(fn (MetadataField $field): mixed => $this->readMetadata($field, $locale), $this->metadataFields());
    }

    private function readMetadata(MetadataField $field, string $locale): mixed
    {
        $this->loadMissing('metadata');
        $storedLocale = $field->translated ? $locale : Metadata::UNTRANSLATED_LOCALE;
        $row = $this->metadata->first(
            fn (Metadata $meta): bool => $meta->meta_key === $field->key && $meta->locale === $storedLocale,
        );

        return $field->fromStorage($row?->meta_value);
    }
}
