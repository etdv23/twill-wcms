<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Components\Support\BannerData;
use Etdv\Wcms\Twill\Components\Support\GroupData;

function blocksRichTextTypographyCss(): string
{
    $packageRoot = dirname(__DIR__, 3);
    $manifest = json_decode(file_get_contents($packageRoot.'/dist/manifest.json'), true, flags: JSON_THROW_ON_ERROR);

    return file_get_contents($packageRoot.'/dist/'.$manifest['resources/css/tw.css']['file']);
}

it('ships typography, inverted typography and the dark surface colour in the compiled CSS', function () {
    $css = blocksRichTextTypographyCss();

    expect($css)->toMatch('/\.prose\{/')
        ->toContain('.prose-invert')
        ->toContain('.wcms-text-light\:prose-invert')
        ->toMatch('/\.dark\\\\:bg-body-dark:where\(\.dark, \.dark \*\)\{|\.dark\\\\:bg-body-dark\{/')
        ->toContain('--color-body-dark');
});

it('styles headings and list markers inside prose', function () {
    $css = blocksRichTextTypographyCss();

    expect($css)->toMatch('/\.prose :where\(h2\):not\(:where\(\[class~=not-prose\]/')
        ->toMatch('/\.prose :where\(ul\):not\(:where\(\[class~=not-prose\]/')
        ->toContain('list-style-type:disc');
});

it('inverts rich text nested in light-text blocks', function () {
    $block = new Block(['content' => ['richtext_text' => [app()->getLocale() => '<h2>Heading</h2><ul><li>Item</li></ul>']]]);
    $html = view('twill-wcms::site.blocks.richtext', ['block' => $block, 'centering' => ''])->render();

    expect($html)->toContain('prose wcms-text-light:prose-invert')
        ->and(GroupData::prepare(values: ['theme' => 'light', 'backgroundMode' => 'solid', 'backgroundColor' => '#000000'])['sectionClasses'])
        ->toContain('wcms-text-light')
        ->and(GroupData::prepare(values: [])['sectionClasses'])->not->toContain('wcms-text-light')
        ->and(BannerData::prepare(values: ['title' => 'Banner', 'theme' => 'light', 'backgroundMode' => 'solid', 'backgroundColor' => '#000000'])['sectionClasses'] ?? '')
        ->toContain('wcms-text-light');
});
