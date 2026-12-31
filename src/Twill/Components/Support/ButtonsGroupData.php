<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class ButtonsGroupData
{
    public const MAX_BUTTONS = 6;

    public const BUTTONS_FIELD = 'buttons_group_buttons';

    public const ALIGNMENTS = [
        'left' => ['label' => 'Left', 'class' => 'justify-start'],
        'center' => ['label' => 'Center', 'class' => 'justify-center'],
        'right' => ['label' => 'Right', 'class' => 'justify-end'],
    ];

    public const DEFAULT_ALIGNMENT = 'left';

    /**
     * @param  array{
     *     alignment?: mixed,
     *     anchor?: mixed,
     *     classes?: mixed,
     *     padding?: array<string, mixed>,
     *     margin?: array<string, mixed>,
     *     parentEditor?: ?string,
     * }  $values
     * @return array{anchor: ?string, classes: string, justifyClass: string, buttons: array<int, array<string, ?string>>}
     */
    public static function prepare(array $values, iterable $buttonItems = []): array
    {
        $alignment = BlockPresentation::choice($values['alignment'] ?? null, array_keys(self::ALIGNMENTS), self::DEFAULT_ALIGNMENT);

        return [
            'anchor' => BlockPresentation::anchor($values['anchor'] ?? null),
            'classes' => implode(' ', [
                'wcms-block twill-block-buttons-group',
                ...Spacing::wrapperClasses($values),
                ...BlockPresentation::additionalClasses($values['classes'] ?? null),
            ]),
            'justifyClass' => self::ALIGNMENTS[$alignment]['class'],
            'buttons' => ButtonGroup::normalize($buttonItems, ButtonGroup::THEME_INHERIT),
        ];
    }
}
