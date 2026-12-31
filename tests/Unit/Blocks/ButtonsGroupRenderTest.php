<?php

use A17\Twill\Helpers\BlockRenderer;
use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;

/**
 * @param  array<string, mixed>  $content
 * @param  list<Block>  $children
 */
function blocksButtonsGroupBlock(string $type, array $content, array $children = [], ?string $childKey = null): Block
{
    static $id = 0;

    $block = new Block(['type' => $type, 'child_key' => $childKey, 'position' => ++$id, 'content' => $content, 'editor_name' => 'default']);
    $block->id = $id;
    $block->setRelation('children', collect($children));
    $block->setRelation('medias', collect());

    return $block;
}

/**
 * @param  list<string>  $labels
 * @param  array<string, mixed>  $content
 */
function blocksButtonsGroup(array $labels, array $content = [], ?string $childKey = null): Block
{
    return blocksButtonsGroupBlock('buttons-group', $content, array_map(
        fn (string $label): Block => blocksButtonsGroupBlock('button', ['label' => ['en' => $label], 'url' => ['en' => '/x'], 'style' => 'primary'], childKey: 'buttons_group_buttons'),
        $labels,
    ), $childKey);
}

function blocksButtonsGroupXPath(Block $block): DOMXPath
{
    return htmlXPath(BlockRenderer::getNestedBlocksForBlock($block, new Page, 'default')->renderView([], []));
}

/**
 * @return list<string>
 */
function blocksButtonsGroupLabels(DOMXPath $xpath): array
{
    return array_map(fn (DOMNode $link): string => $link->textContent, iterator_to_array($xpath->query('//a'), false));
}

beforeEach(fn () => app()->setLocale('en'));

it('renders buttons in order with the same structure for one or several', function (array $labels) {
    $xpath = blocksButtonsGroupXPath(blocksButtonsGroup($labels));

    expect(blocksButtonsGroupLabels($xpath))->toBe($labels)
        ->and($xpath->query('/body/div[contains(@class, "twill-block-buttons-group")]/div[contains(@class, "wcms-button-group")]/a')->length)->toBe(count($labels));
})->with([[['One']], [['One', 'Two', 'Three']]]);

it('aligns the buttons', function (mixed $alignment, string $class) {
    $group = blocksButtonsGroupXPath(blocksButtonsGroup(['One'], ['buttons_group_alignment' => $alignment]))->query('//div[contains(@class, "wcms-button-group")]')->item(0);

    expect(explode(' ', (string) domElement($group)?->getAttribute('class')))->toContain($class, 'flex-wrap');
})->with([
    ['left', 'justify-start'],
    ['center', 'justify-center'],
    ['right', 'justify-end'],
    ['diagonal', 'justify-start'],
    [null, 'justify-start'],
]);

it('applies spacing, anchor and classes to the wrapper', function () {
    $wrapper = domElement(blocksButtonsGroupXPath(blocksButtonsGroup(['One'], [
        'buttons_group_padding_top' => 'pt-4',
        'buttons_group_margin_bottom' => 'mb-8',
        'buttons_group_anchor' => 'cta',
        'buttons_group_html_classes' => 'featured "bad"',
    ]))->query('/body/div')->item(0));

    expect($wrapper?->getAttribute('id'))->toBe('cta')
        ->and(explode(' ', (string) $wrapper?->getAttribute('class')))->toContain('pt-4', 'mb-8', 'mx-auto', 'featured')->not->toContain('"bad"');
});

it('omits an unsafe anchor', function () {
    $wrapper = domElement(blocksButtonsGroupXPath(blocksButtonsGroup(['One'], ['buttons_group_anchor' => 'two words']))->query('/body/div')->item(0));

    expect($wrapper?->hasAttribute('id'))->toBeFalse();
});

it('follows the light text theme of a surrounding Group', function () {
    $xpath = blocksButtonsGroupXPath(blocksButtonsGroupBlock('group', ['group_text_theme' => 'light'], [
        blocksButtonsGroup(['One'], childKey: 'group_items'),
    ]));

    expect(domElement($xpath->query('//*[contains(concat(" ", @class, " "), " wcms-text-light ")]//a')->item(0))?->getAttribute('class'))
        ->toContain('bg-wcms-button-dark', 'wcms-text-light:bg-wcms-button-light', 'wcms-text-light:text-wcms-button-dark');
});

it('renders nothing without a valid button', function (Block $block) {
    expect(trim(BlockRenderer::getNestedBlocksForBlock($block, new Page, 'default')->renderView([], [])))->toBe('');
})->with([
    'no buttons' => [fn () => blocksButtonsGroup([])],
    'no label' => [fn () => blocksButtonsGroup([''], ['buttons_group_anchor' => 'cta'])],
]);

it('compiles every class buttons use', function () {
    $dist = dirname(__DIR__, 3).'/dist';
    $css = '';
    foreach (json_decode((string) file_get_contents("$dist/manifest.json"), true, flags: JSON_THROW_ON_ERROR) as $entry) {
        $css .= str_ends_with($entry['file'], '.css') ? file_get_contents("$dist/{$entry['file']}") : '';
    }

    foreach ([
        ...array_map(fn (string $radius): string => ".rounded-$radius{", ['none', 'xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl', 'full']),
        '.justify-start{', '.justify-center{', '.justify-end{', '.size-4{',
        '.wcms-text-light .wcms-text-light\:bg-wcms-button-light{',
        '.wcms-text-light .wcms-text-light\:border-wcms-button-light{',
        '.wcms-text-light .wcms-text-light\:hover\:bg-wcms-button-light',
        '.wcms-text-light .wcms-text-light\:focus-visible\:outline-wcms-button-light',
    ] as $selector) {
        expect($css)->toContain($selector);
    }
});
