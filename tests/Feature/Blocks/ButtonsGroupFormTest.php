<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Components\Blocks\ButtonsGroup;
use Illuminate\Support\Facades\Validator;

it('discovers the Buttons Group component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'buttons-group');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(ButtonsGroup::class)
        ->and($blocks->first()->title)->toBe('Buttons Group');
});

describe('Buttons Group form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'buttons-group')->first()->renderForm()->render();
    });

    it('holds up to six shared buttons', function () {
        expect($this->form)
            ->toContain("repeaterName('buttons_group_buttons')")
            ->toMatch('/<a17-repeater\b[^>]*type="button"[^>]*:max="6"/s');
    });

    it('defaults Alignment to Left', function () {
        preg_match('/<a17-vselect\b[^>]*fieldName\(\'buttons_group_alignment\'\)[^>]*>/s', $this->form, $select);
        preg_match('/:options=\'([^\']*)\'/s', $select[0] ?? '', $options);

        expect(array_column(json_decode(html_entity_decode($options[1] ?? ''), true, flags: JSON_THROW_ON_ERROR), 'value'))
            ->toBe(['left', 'center', 'right'])
            ->and($select[0])->toContain(':selected="{&quot;value&quot;:&quot;left&quot;,&quot;label&quot;:&quot;Left&quot;}"');
    });

    it('keeps layout, spacing and advanced settings in tabs after the buttons', function () {
        $offsets = array_map(fn (string $needle): int|false => strpos($this->form, $needle), [
            "repeaterName('buttons_group_buttons')",
            'Block settings',
            '<template slot="layout">',
            "fieldName('buttons_group_alignment')",
            '<template slot="spacing">',
            "fieldName('buttons_group_padding_top')",
            "fieldName('buttons_group_margin_left')",
            '<template slot="advanced">',
            "fieldName('buttons_group_anchor')",
            "fieldName('buttons_group_html_classes')",
        ]);
        $sorted = $offsets;
        sort($sorted);

        expect($offsets)->not->toContain(false)->toBe($sorted)
            ->and($this->form)->not->toContain('<a17-locale');
    });
});

it('validates alignment', function (string $value, bool $passes) {
    expect(Validator::make(['buttons_group_alignment' => $value], (new ButtonsGroup)->getValidationRules())->passes())->toBe($passes);
})->with([
    ['center', true],
    ['justify', false],
]);
