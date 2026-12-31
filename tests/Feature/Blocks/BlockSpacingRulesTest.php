<?php

use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\Blocks\Accordion;
use Etdv\Wcms\Twill\Components\Blocks\Banner;
use Etdv\Wcms\Twill\Components\Blocks\ButtonsGroup;
use Etdv\Wcms\Twill\Components\Blocks\Embed;
use Etdv\Wcms\Twill\Components\Blocks\Gallery;
use Etdv\Wcms\Twill\Components\Blocks\Grid;
use Etdv\Wcms\Twill\Components\Blocks\GridColumn;
use Etdv\Wcms\Twill\Components\Blocks\Group;
use Etdv\Wcms\Twill\Components\Blocks\Image;
use Etdv\Wcms\Twill\Components\Blocks\PostsArchive;
use Etdv\Wcms\Twill\Components\Support\Spacing;

dataset('blocks with spacing rules', [
    'Accordion' => [Accordion::class, 'accordion'],
    'Banner' => [Banner::class, 'banner'],
    'Buttons Group' => [ButtonsGroup::class, 'buttons_group'],
    'Embed' => [Embed::class, 'embed'],
    'Gallery' => [Gallery::class, 'gallery'],
    'Grid' => [Grid::class, 'grid'],
    'Grid column' => [GridColumn::class, 'grid_column'],
    'Group' => [Group::class, 'group'],
    'Image' => [Image::class, 'image'],
    'Posts Archive' => [PostsArchive::class, 'posts_archive'],
]);

/** @param class-string<TwillBlockComponent> $component */
it('wires the shared spacing rules to the block’s field prefix', function (string $component, string $prefix) {
    $expected = [...Spacing::rulesForSides($prefix, 'padding'), ...Spacing::rulesForSides($prefix, 'margin')];
    $rules = (new $component)->getValidationRules();

    expect(array_intersect_key($rules, $expected))->toEqual($expected);
})->with('blocks with spacing rules');
