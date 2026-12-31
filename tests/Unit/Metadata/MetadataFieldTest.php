<?php

use Etdv\Wcms\Twill\Metadata\MetadataField;

it('round-trips each type through storage', function (string $type, mixed $value, string $stored) {
    $field = MetadataField::untranslated('_key')->type($type);

    expect($field->toStorage($value))->toBe($stored)
        ->and($field->fromStorage($stored))->toBe($value);
})->with([
    'string' => ['string', 'Hello', 'Hello'],
    'integer' => ['integer', 42, '42'],
    'float' => ['float', 1.5, '1.5'],
    'boolean true' => ['boolean', true, '1'],
    'boolean false' => ['boolean', false, '0'],
    'array' => ['array', ['a' => 1, 'b' => [2]], '{"a":1,"b":[2]}'],
]);

it('stores submitted form values in their declared type', function (string $type, mixed $submitted, string $stored) {
    expect(MetadataField::untranslated('_key')->type($type)->toStorage($submitted))->toBe($stored);
})->with([
    'checkbox string' => ['boolean', 'false', '0'],
    'numeric string' => ['integer', '7', '7'],
]);

it('stores empty values as null and reads null as no value', function (mixed $empty) {
    $field = MetadataField::translated('_key');

    expect($field->toStorage($empty))->toBeNull()
        ->and($field->fromStorage(null))->toBeNull();
})->with([null, '', [[]]]);

it('rejects an unknown type naming the key', function () {
    MetadataField::untranslated('_noindex')->type('date');
})->throws(InvalidArgumentException::class, '_noindex');

it('builds a declaration from a config entry', function () {
    $field = MetadataField::fromConfig('_noindex', ['translated' => false, 'type' => 'boolean', 'rules' => ['accepted']]);

    expect($field->key)->toBe('_noindex')
        ->and($field->translated)->toBeFalse()
        ->and($field->valueRules())->toBe(['nullable', 'boolean', 'accepted']);
});
