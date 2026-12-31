<?php

use A17\Twill\Helpers\BlockRenderer;
use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;

function blocksBannerRepeatersChild(int $id, string $type, string $childKey, int $position, array $content): Block
{
    $block = new Block([
        'type' => $type,
        'child_key' => $childKey,
        'position' => $position,
        'content' => $content,
        'editor_name' => 'default',
    ]);
    $block->id = $id;
    $block->setRelation('children', collect());
    $block->setRelation('medias', collect());

    return $block;
}

beforeEach(function () {
    app()->setLocale('en');

    $banner = new Block([
        'type' => 'banner',
        'editor_name' => 'default',
        'content' => [
            'banner_title' => ['en' => 'Repeater banner'],
            'banner_background_mode' => 'gradient',
            'banner_gradient_direction' => 'left-right',
            'banner_padding_right' => 'pr-4',
            'banner_padding_left' => 'pl-2',
        ],
    ]);
    $banner->id = 1;
    $banner->setRelation('medias', collect());
    $banner->setRelation('children', collect([
        blocksBannerRepeatersChild(2, 'button', 'banner_buttons', 1, [
            'label' => ['en' => 'Saved button'],
            'url' => ['en' => 'https://example.com'],
            'style' => 'primary',
            'open_in_new_tab' => false,
        ]),
        blocksBannerRepeatersChild(3, 'gradient-color', 'banner_gradient_colors', 1, ['color' => '#112233']),
        blocksBannerRepeatersChild(4, 'gradient-color', 'banner_gradient_colors', 2, ['color' => '#445566']),
    ]));

    $this->html = BlockRenderer::getNestedBlocksForBlock($banner, new Page, 'default')->renderView([], []);
});

it('renders saved Banner button children', function () {
    expect($this->html)->toContain('wcms-button-group', '>Saved button</a>');
});

it('renders saved Banner gradient children', function () {
    expect($this->html)->toContain('background-image: linear-gradient(to right, #112233 0%, #445566 100%)');
});

it('renders saved Banner spacing classes', function () {
    expect($this->html)->toMatch('/class="[^"]*\bpr-4\b[^"]*\bpl-2\b/');
});
