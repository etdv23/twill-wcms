<?php

use A17\Twill\Models\Block;
use A17\Twill\Services\Blocks\RenderData;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\Blocks\Accordion;
use Etdv\Wcms\Twill\Components\Blocks\Banner;
use Etdv\Wcms\Twill\Components\Blocks\Gallery;
use Etdv\Wcms\Twill\Components\Blocks\Grid;
use Etdv\Wcms\Twill\Components\Blocks\GridColumn;
use Etdv\Wcms\Twill\Components\Blocks\Group;
use Etdv\Wcms\Twill\Components\Blocks\Image;
use Etdv\Wcms\Twill\Components\Blocks\PostsArchive;
use Etdv\Wcms\Twill\Components\Blocks\RichText;

/**
 * @param  class-string<TwillBlockComponent>  $component
 * @param  array<string, mixed>  $content
 * @return list<string> Classes of the block's outer wrapper.
 */
function blocksCenteringClasses(string $component, ?string $parentEditor, array $content = []): array
{
    $block = new Block(['content' => $content]);
    $block->setRelation('medias', collect());
    $data = $component::forRendering($block, new RenderData($block, 'default', [], null, $parentEditor), false)->render()->getData();

    return explode(' ', $data['sectionClasses'] ?? $data['wrapperClasses'] ?? $data['classes'] ?? $data['centering']);
}

dataset('centred blocks', [
    'accordion' => [Accordion::class, 'accordion'],
    'banner' => [Banner::class, 'banner'],
    'gallery' => [Gallery::class, 'gallery'],
    'grid' => [Grid::class, 'grid'],
    'group' => [Group::class, 'group'],
    'image' => [Image::class, 'image'],
    'posts archive' => [PostsArchive::class, 'posts_archive'],
]);

it('centres a block whose margins are Auto', function (string $component, string $prefix) {
    $untouched = array_fill_keys([$prefix.'_margin_top', $prefix.'_margin_right', $prefix.'_margin_bottom', $prefix.'_margin_left'], 'auto');

    foreach ([null, 'grid_column_items'] as $parentEditor) {
        expect(array_values(preg_grep('/^m[trblxy]?-/', blocksCenteringClasses($component, $parentEditor, $untouched))))->toBe(['mx-auto']);
    }
})->with('centred blocks');

it('leaves blocks in a Group to its layout', function (string $component) {
    expect(blocksCenteringClasses($component, 'group_items'))->not->toContain('mx-auto');
})->with('centred blocks');

it('centres Rich text only directly on the page', function (?string $parentEditor, bool $isCentred) {
    expect(in_array('mx-auto', blocksCenteringClasses(RichText::class, $parentEditor), true))->toBe($isCentred);
})->with([
    'on the page' => [null, true],
    'in a Grid column' => ['grid_column_items', false],
    'in a Group' => ['group_items', false],
]);

it('leaves a Grid column to its Grid', function () {
    expect(blocksCenteringClasses(GridColumn::class, 'grid_items'))->not->toContain('mx-auto');
});
