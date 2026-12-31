<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Support\BlockPresentation;

describe('instance ID', function () {
    it('uses the saved block key', function () {
        $block = new Block(['editor_name' => 'default', 'position' => 1, 'content' => []]);
        $block->id = 42;

        expect(BlockPresentation::instanceId($block, 'gallery'))->toBe('gallery-42');
    });

    it('hashes the placement and content of an unsaved block', function () {
        $content = ['gallery_title' => ['en' => 'Team']];
        $block = new Block(['editor_name' => 'default', 'position' => 3, 'content' => $content]);
        $expected = 'accordion-'.substr(hash('xxh3', json_encode(['default', 3, $content]) ?: ''), 0, 12);

        expect(BlockPresentation::instanceId($block, 'accordion'))->toBe($expected)
            ->and(BlockPresentation::instanceId(
                new Block(['editor_name' => 'default', 'position' => 4, 'content' => $content]),
                'accordion',
            ))->not->toBe($expected);
    });
});

it('detects readable rich text', function (string $html, bool $readable) {
    expect(BlockPresentation::hasReadableText($html))->toBe($readable);
})->with([
    'paragraph' => ['<p>Hello</p>', true],
    'zero' => ['0', true],
    'empty paragraph' => ['<p></p>', false],
    'non-breaking space' => ['<p>&nbsp;</p>', false],
    'whitespace' => ["  \n ", false],
]);
