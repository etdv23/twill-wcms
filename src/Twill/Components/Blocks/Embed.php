<?php

namespace Etdv\Wcms\Twill\Components\Blocks;

use A17\Twill\Services\Forms\Form;
use A17\Twill\View\Components\Blocks\TwillBlockComponent;
use Etdv\Wcms\Twill\Components\BlockFormField\EmbedFormField;
use Etdv\Wcms\Twill\Components\Support\EmbedData;
use Etdv\Wcms\Twill\Components\Support\EmbedSnippet;
use Etdv\Wcms\Twill\Components\Support\HasSpacing;
use Etdv\Wcms\Twill\Components\Support\Spacing;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class Embed extends TwillBlockComponent
{
    use HasSpacing;

    public static function getBlockIdentifier(): string
    {
        return 'embed';
    }

    public static function getBlockTitle(): string
    {
        return 'Embed';
    }

    public static function getBlockGroup(): string
    {
        return 'app';
    }

    public static function getBlockIcon(): string
    {
        return 'b-iframe';
    }

    public function getForm(): Form
    {
        return Form::make([EmbedFormField::make()]);
    }

    public function getValidationRules(): array
    {
        return [
            'embed_alignment' => ['nullable', Rule::in(array_keys(EmbedData::ALIGNMENTS))],
            ...Spacing::rulesForSides('embed', 'padding'),
            ...Spacing::rulesForSides('embed', 'margin'),
        ];
    }

    public function render(): View
    {
        $translations = $this->input(EmbedSnippet::FIELD);
        $locale = app()->getLocale();

        return view('twill-wcms::site.blocks.embed', EmbedData::prepare([
            'code' => is_array($translations) ? ($translations[$locale] ?? $this->translatedInput(EmbedSnippet::FIELD)) : null,
            'alignment' => $this->input('embed_alignment'),
            'anchor' => $this->input('embed_anchor'),
            'classes' => $this->input('embed_html_classes'),
            ...$this->spacingValues('embed'),
        ]));
    }
}
