<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class EmbedData
{
    public const ALIGNMENTS = [
        'left' => ['label' => 'Left'],
        'center' => ['label' => 'Center'],
        'right' => ['label' => 'Right'],
    ];

    public const DEFAULT_ALIGNMENT = 'left';

    /**
     * @param  array{code?: mixed, alignment?: mixed, anchor?: mixed, classes?: mixed, padding?: array<string, mixed>, margin?: array<string, mixed>, parentEditor?: ?string}  $values
     * @return array{anchor: ?string, classes: string, alignment: string, frame: array<string, string>|null}
     */
    public static function prepare(array $values): array
    {
        return [
            'anchor' => BlockPresentation::anchor($values['anchor'] ?? null),
            'classes' => implode(' ', [
                'wcms-block twill-block-embed',
                ...Spacing::wrapperClasses($values),
                ...BlockPresentation::additionalClasses($values['classes'] ?? null),
            ]),
            'alignment' => BlockPresentation::choice($values['alignment'] ?? null, array_keys(self::ALIGNMENTS), self::DEFAULT_ALIGNMENT),
            'frame' => EmbedSnippet::parse($values['code'] ?? null)?->frame,
        ];
    }
}
