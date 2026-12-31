<?php

namespace Etdv\Wcms\Twill\Components\Support;

final class GroupData
{
    public const ITEMS_EDITOR = 'group_items';

    public const LAYOUTS = ['stack', 'row'];

    public const DISTRIBUTIONS = [
        'start' => 'md:justify-start',
        'center' => 'md:justify-center',
        'end' => 'md:justify-end',
        'between' => 'md:justify-between',
        'around' => 'md:justify-around',
        'evenly' => 'md:justify-evenly',
    ];

    public const DEFAULT_GAP = 'gap-6';

    public static function prepare(
        array $values,
        iterable $gradientItems = [],
        ?string $backgroundImage = null,
    ): array {
        $layout = BlockPresentation::choice($values['layout'] ?? null, self::LAYOUTS, 'stack');
        $background = BlockPresentation::background(
            mode: $values['backgroundMode'] ?? null,
            color: $values['backgroundColor'] ?? null,
            theme: $values['theme'] ?? null,
            gradientDirection: $values['gradientDirection'] ?? null,
            gradientItems: $gradientItems,
            image: $backgroundImage,
        );
        $border = Border::prepare($values['border'] ?? []);
        $spacing = Spacing::wrapperClasses($values);

        $sectionClasses = array_filter([
            'wcms-block',
            'twill-block-group',
            'relative',
            'isolate',
            'overflow-hidden',
            $background['theme'] === 'light' ? 'text-white wcms-text-light' : 'text-slate-900',
            ...$spacing,
            ...$border['classes'],
            ...BlockPresentation::additionalClasses($values['additionalClasses'] ?? null),
        ]);
        $contentClasses = ['relative', 'z-10', 'flex', 'flex-col'];

        if ($layout === 'row') {
            $contentClasses[] = 'md:flex-row';
            $contentClasses[] = 'md:flex-wrap';
            $contentClasses[] = Spacing::classFor('gap', $values['gap'] ?? null, self::DEFAULT_GAP);
            $contentClasses[] = self::DISTRIBUTIONS[BlockPresentation::choice($values['distribution'] ?? null, array_keys(self::DISTRIBUTIONS), 'start')];
        } else {
            $contentClasses[] = self::DEFAULT_GAP;
        }

        return [
            'anchor' => BlockPresentation::anchor($values['anchor'] ?? null),
            'sectionClasses' => implode(' ', $sectionClasses),
            'contentClasses' => implode(' ', $contentClasses),
            'backgroundStyle' => $background['style'],
            'sectionStyle' => $border['style'],
            'hasBackground' => $background['hasBackground'],
            'hasBackgroundImage' => $background['hasBackgroundImage'],
            'backgroundMode' => $background['mode'],
            'theme' => $background['theme'],
            'layout' => $layout,
        ];
    }
}
