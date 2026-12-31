<?php

use A17\Twill\Facades\TwillBlocks;

/**
 * @param  array<string, mixed>  $content
 * @param  array<string, list<array<string, mixed>>>  $blocks
 * @param  array<string, mixed>  $medias
 * @param  array<string, mixed>  $browsers
 * @return array{
 *     id: int, type: string, is_repeater: bool, editor_name: string, content: array<string, mixed>,
 *     blocks: array<string, list<array<string, mixed>>>, medias: array<string, mixed>, browsers: array<string, mixed>
 * }
 */
function submittedBlock(
    string $name,
    array $content = [],
    array $blocks = [],
    array $medias = [],
    array $browsers = [],
    string $editor = 'default',
    bool $repeater = false,
): array {
    static $nextId = 10000000;

    $component = TwillBlocks::findByName($name)->component
        ?? throw new InvalidArgumentException("No Twill block is registered as [$name].");

    return [
        'id' => ++$nextId,
        'type' => $component,
        'is_repeater' => $repeater,
        'editor_name' => $editor,
        'content' => $content,
        'blocks' => $blocks,
        'medias' => $medias,
        'browsers' => $browsers,
    ];
}

/**
 * @return list<array{value: string, published: true}>
 */
function publishedLanguages(string ...$locales): array
{
    return array_map(static fn (string $locale): array => ['value' => $locale, 'published' => true], $locales);
}
