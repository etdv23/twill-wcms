<?php

namespace Etdv\Wcms\Twill\Metadata;

use Etdv\Wcms\Twill\Models\Metadata;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Boot-time declarations apply to subclasses, which cannot redeclare inherited keys.
 */
final class MetadataRegistry
{
    /**
     * @var array<class-string<Model>, array<string, MetadataField>>
     */
    private array $declared = [];

    /**
     * @var array<class-string<Model>, string>
     */
    private array $configModules = [];

    /**
     * @param  class-string<Model>  $model
     *
     * @throws InvalidArgumentException when a key is invalid or already declared
     */
    public function register(string $model, MetadataField ...$fields): void
    {
        foreach ($fields as $field) {
            $this->assertDeclarable($model, $field);

            if (array_key_exists($field->key, $this->for($model))) {
                throw $this->invalid($model, $field->key, 'is declared twice');
            }

            $this->declared[$model][$field->key] = $field;
        }
    }

    /**
     * Reads declarations for a model from `twill-wcms.<module>.metadata` each time they are looked up.
     *
     * @param  class-string<Model>  $model
     */
    public function registerConfigModule(string $model, string $module): void
    {
        $this->configModules[$model] = $module;
    }

    /**
     * @param  Model|class-string<Model>  $model
     * @return array<string, MetadataField>
     *
     * @throws InvalidArgumentException when a configured key is invalid or declared twice
     */
    public function for(Model|string $model): array
    {
        $class = is_string($model) ? $model : $model::class;
        $fields = [];

        foreach ([$class, ...array_values(class_parents($class) ?: [])] as $owner) {
            foreach ([...($this->declared[$owner] ?? []), ...$this->configured($owner)] as $field) {
                if (array_key_exists($field->key, $fields)) {
                    throw $this->invalid($class, $field->key, 'is declared twice');
                }

                $fields[$field->key] = $field;
            }
        }

        return $fields;
    }

    /**
     * Validation rules for every declared key of a model; translated keys accept configured locales only.
     *
     * @param  Model|class-string<Model>  $model
     * @return array<string, list<mixed>>
     */
    public function rulesFor(Model|string $model): array
    {
        $rules = [];

        foreach ($this->for($model) as $key => $field) {
            if ($field->translated) {
                $rules[$key] = ['sometimes', 'nullable', 'array:'.implode(',', getLocales())];
                $rules[$key.'.*'] = $field->valueRules();
            } else {
                $rules[$key] = ['sometimes', ...$field->valueRules()];
            }
        }

        return $rules;
    }

    /**
     * Resolves every config module once so a malformed entry fails at boot rather than on first use.
     */
    public function validateConfigured(): void
    {
        foreach (array_keys($this->configModules) as $model) {
            $this->for($model);
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @return list<MetadataField>
     */
    private function configured(string $model): array
    {
        $module = $this->configModules[$model] ?? null;
        $entries = $module === null ? [] : config("twill-wcms.{$module}.metadata", []);
        $fields = [];

        foreach (is_array($entries) ? $entries : [] as $key => $definition) {
            if (! is_string($key) || ! is_array($definition)) {
                throw $this->invalid($model, (string) $key, "must map to an array in twill-wcms.{$module}.metadata");
            }

            $field = MetadataField::fromConfig($key, $definition);
            $this->assertDeclarable($model, $field);
            $fields[] = $field;
        }

        return $fields;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function assertDeclarable(string $model, MetadataField $field): void
    {
        if (trim($field->key) === '') {
            throw $this->invalid($model, $field->key, 'is empty');
        }

        if (strlen($field->key) > Metadata::KEY_MAX_LENGTH) {
            throw $this->invalid($model, $field->key, 'is longer than '.Metadata::KEY_MAX_LENGTH.' characters');
        }

        $instance = new $model;
        $translated = property_exists($instance, 'translatedAttributes') && is_array($instance->translatedAttributes)
            ? $instance->translatedAttributes
            : [];

        if (in_array($field->key, [...$instance->getFillable(), ...$translated], true)) {
            throw $this->invalid($model, $field->key, 'is already an attribute of the model');
        }
    }

    private function invalid(string $model, string $key, string $reason): InvalidArgumentException
    {
        return new InvalidArgumentException("Metadata key [{$key}] for [{$model}] {$reason}.");
    }
}
