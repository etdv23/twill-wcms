<?php

namespace Etdv\Wcms\Twill\Components\Support;

trait HasSpacing
{
    /**
     * The stored `{prefix}_padding_*` and `{prefix}_margin_*` values, for `Spacing::wrapperClasses()`.
     *
     * @return array{padding: array<string, mixed>, margin: array<string, mixed>, parentEditor: ?string}
     */
    private function spacingValues(string $prefix): array
    {
        return [
            'padding' => Spacing::sideValues($this->input(...), $prefix, 'padding'),
            'margin' => Spacing::sideValues($this->input(...), $prefix, 'margin'),
            'parentEditor' => $this->parentEditor(),
        ];
    }

    private function parentEditor(): ?string
    {
        return $this->renderData->parentEditorName ?? null;
    }
}
