<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Block;
use A17\Twill\Services\Blocks\RenderData;
use Etdv\Wcms\Twill\Components\Blocks\Accordion;

it('registers Accordion item as a limited repeater, not a standalone block', function () {
    $blocks = TwillBlocks::getBlocks();
    $item = TwillBlocks::getRepeaters()->where('name', 'accordion_item')->sole();

    expect($blocks->where('name', 'accordion')->count())->toBe(1)
        ->and($blocks->contains('name', 'accordion_item'))->toBeFalse()
        ->and((int) $item->max)->toBe(12);
});

describe('Accordion form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'accordion')->sole()->renderForm()->render();
    });

    it('binds the repeater, settings slots and spacing defaults', function () {
        expect($this->form)->toContain(
            "repeaterName('accordion_items')",
            '<a17-repeater',
            ':max="12"',
            'slot="spacing"',
            'slot="advanced"',
            "fieldName('accordion_output_faq_schema')",
            '&quot;value&quot;:&quot;pt-0&quot;',
            '&quot;value&quot;:&quot;pr-0&quot;',
            '&quot;value&quot;:&quot;pb-0&quot;',
            '&quot;value&quot;:&quot;pl-0&quot;',
            ':selected="{&quot;value&quot;:&quot;auto&quot;,&quot;label&quot;:&quot;Auto&quot;}"',
        );
    });

    it('uses the Twill repeater and Banner-style settings grids', function () {
        expect($this->form)->not->toContain('<a17-accordion-items')
            ->and(substr_count($this->form, '<div class="wcms-spacing-settings">'))->toBe(1)
            ->and(substr_count($this->form, 'grid-template-columns: repeat(2, minmax(0, 1fr))'))->toBe(1);
    });

    it('binds every settings field', function () {
        foreach ([
            'accordion_padding_top', 'accordion_padding_right', 'accordion_padding_bottom', 'accordion_padding_left',
            'accordion_margin_top', 'accordion_margin_right', 'accordion_margin_bottom', 'accordion_margin_left',
            'accordion_anchor', 'accordion_html_classes',
        ] as $field) {
            expect($this->form)->toContain("fieldName('$field')");
        }
    });
});

it('binds the Accordion item title and rich content without a nested block editor', function () {
    $itemForm = view('twill-wcms::admin.repeaters.accordion_item')->render();

    expect($itemForm)
        ->toContain("fieldName('accordion_item_title')", "fieldName('accordion_item_content')", 'type="a17-enhanced-wysiwyg"')
        ->not->toContain('<a17-blocks');
});

it('normalizes Accordion render spacing classes', function () {
    $component = new Accordion;
    $component->block = new Block(['content' => [
        'accordion_padding_top' => 'pt-12',
        'accordion_padding_right' => 'ml-4',
        'accordion_padding_bottom' => 6,
        'accordion_margin_top' => 'mt-2',
        'accordion_margin_right' => 'pr-4',
        'accordion_margin_left' => '12',
    ]]);
    $component->renderData = new RenderData($component->block, 'default', []);

    expect($component->render()->getData()['classes'])
        ->toContain('pt-12', 'pr-0', 'pb-6', 'pl-0', 'mx-auto', 'mt-2', 'ml-12')
        ->not->toContain('mr-0')
        ->not->toContain('mb-0');
});

it('offers the item heading levels with H2 as the default', function () {
    $form = TwillBlocks::getBlocks()->where('name', 'accordion')->sole()->renderForm()->render();
    preg_match_all('/<a17-vselect\b[^>]*>/s', $form, $selects);
    $select = collect($selects[0])->first(fn (string $tag): bool => str_contains($tag, "fieldName('accordion_heading_level')"));
    preg_match('/:options=\'([^\']*)\'/s', (string) $select, $options);

    expect($select)->toContain(':selected="{&quot;value&quot;:&quot;h2&quot;')
        ->and(array_column(json_decode(html_entity_decode($options[1] ?? '[]'), true), 'value'))->toBe(['h2', 'h3', 'h4']);
});

it('leaves the FAQ schema checkbox off for a new accordion', function () {
    $form = TwillBlocks::getBlocks()->where('name', 'accordion')->sole()->renderForm()->render();
    preg_match('/<a17-singlecheckbox[^>]*fieldName\(\'accordion_output_faq_schema\'\)[^>]*>/s', $form, $checkbox);

    expect($checkbox[0] ?? '')->toContain(':initial-value="false"');
});
