<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Components\Support\ButtonGroup;
use Etdv\Wcms\Twill\Components\Support\Gradient;

require_once dirname(__DIR__, 2).'/support/linkable-module.php';

describe('button repeater', function () {
    beforeEach(function () {
        $buttonRepeaters = TwillBlocks::getRepeaters()->where('name', 'button');

        expect($buttonRepeaters)->toHaveCount(1);

        $this->buttonForm = (string) $buttonRepeaters->first()->renderForm();
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->buttonForm, $localizedFields);
        $this->localizedFields = $localizedFields[0];
    });

    it('binds every button field to the repeater', function () {
        foreach (['label', 'destination_type', 'url', 'linkables', 'open_in_new_tab', 'style', 'radius', 'icon_key', 'icon_position'] as $name) {
            expect($this->buttonForm)->toContain("fieldName('$name')");
        }
    });

    it('translates only the label and URL', function () {
        expect($this->localizedFields)->toHaveCount(2)
            ->and($this->localizedFields[0])->toContain("fieldName('label')")
            ->and($this->localizedFields[1])->toContain("fieldName('url')");
    });

    it('offers the options and defaults of each choice', function (string $tag, string $name, array $options, string $default) {
        preg_match('/<a17-'.$tag.'\b[^>]*fieldName\(\''.$name.'\'\)[^>]*>/s', $this->buttonForm, $field);
        preg_match('/:options=(["\'])(.*?)\1/s', $field[0] ?? '', $json);

        expect(array_column(json_decode(html_entity_decode($json[2] ?? ''), true, flags: JSON_THROW_ON_ERROR), 'label', 'value'))->toBe($options)
            ->and(html_entity_decode($field[0]))->toMatch('/(:selected="\{"value":"|selected="|initial-value=[\'"]+)'.$default.'\b/');
    })->with([
        'destination' => ['singleselect', 'destination_type', ['url' => 'Custom URL', 'entity' => 'Content'], 'url'],
        'style' => ['vselect', 'style', ['primary' => 'Filled', 'secondary' => 'Outline', 'link' => 'Text'], 'secondary'],
        'radius' => ['vselect', 'radius', ['none' => 'None', 'xs' => 'XS', 'sm' => 'SM', 'md' => 'MD', 'lg' => 'LG', 'xl' => 'XL', '2xl' => '2XL', '3xl' => '3XL', 'full' => 'Full'], 'sm'],
        'icon position' => ['singleselect', 'icon_position', ['left' => 'Left', 'right' => 'Right'], 'left'],
    ]);

    it('shows only the field of the chosen destination, and Radius only for shaped styles', function (string $field, string $values, string $shown) {
        $matched = preg_match(
            '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\''.$field.'\'\)")(?=[^>]*required-field-values='.preg_quote($values, '/').')(?=[^>]*:keep-alive="true")[^>]*>(.*?)<\/a17-connectorfield>/s',
            $this->buttonForm,
            $connected,
        );

        expect($matched)->toBe(1)
            ->and($connected[1])->toContain("fieldName('$shown')");
    })->with([
        ['destination_type', '"\'url\'"', 'url'],
        ['destination_type', '"\'entity\'"', 'linkables'],
        ['style', '\'["primary","secondary"]\'', 'radius'],
    ]);

    it('keeps the essential fields visible and collapses the other settings', function () {
        $offsets = array_map(fn (string $needle): int|false => strpos($this->buttonForm, $needle), [
            "fieldName('label')",
            "fieldName('destination_type')",
            "fieldName('url')",
            "fieldName('linkables')",
            "fieldName('open_in_new_tab')",
            '<details>',
            '<summary>Button settings</summary>',
            '<template slot="style">',
            "fieldName('style')",
            "fieldName('radius')",
            '<template slot="icon">',
            "fieldName('icon_key')",
            "fieldName('icon_position')",
            '</details>',
        ]);
        $sorted = $offsets;
        sort($sorted);

        expect($offsets)->not->toContain(false)->toBe($sorted);
    });

    it('browses every linkable module for one item', function () {
        app(LinkableModuleRegistry::class)->register(linkableModuleStub(PostTag::class, 'postTags', 'Topics'));
        $form = html_entity_decode((string) TwillBlocks::getRepeaters()->where('name', 'button')->first()->renderForm());
        preg_match('/<a17-browserfield\b.*?:endpoints="(\[.*?\])".*?>/s', $form, $browser);

        expect(array_column(json_decode($browser[1] ?? '', true, flags: JSON_THROW_ON_ERROR), 'label'))->toBe(['Pages', 'Posts', 'Topics'])
            ->and($browser[0])->toContain(':max="1"');
    });

    it('shows validation messages for the content and icon fields', function (string $field) {
        expect($this->buttonForm)->toContain('<a17-inputframe :name="fieldName(\''.$field.'\')">');
    })->with(['linkables', 'icon_key']);
});

it('offers a shared gradient color repeater with a four-item maximum', function () {
    $gradientRepeaters = TwillBlocks::getRepeaters()->where('name', 'gradient-color');

    expect($gradientRepeaters)->toHaveCount(1);

    $gradient = $gradientRepeaters->first();
    $gradientForm = (string) $gradient->renderForm();

    expect($gradient->max)->toBe(4)
        ->and($gradientForm)->toContain("fieldName('color')", '<a17-colorfield')
        ->and($gradientForm)->not->toContain('<a17-locale');
});

it('normalizes gradients', function (array $colors, ?string $direction, ?string $expected) {
    $normalized = $direction === null ? Gradient::normalize($colors) : Gradient::normalize($colors, $direction);

    expect($normalized)->toBe($expected);
})->with([
    'top-bottom' => [
        [['color' => '#000000'], ['color' => '#ffffff']],
        'top-bottom',
        'linear-gradient(to bottom, #000000 0%, #FFFFFF 100%)',
    ],
    'left-right' => [
        [['color' => '#ff0000'], ['color' => '#00ff00'], ['color' => '#0000ff']],
        'left-right',
        'linear-gradient(to right, #FF0000 0%, #00FF00 50%, #0000FF 100%)',
    ],
    'top-left-bottom-right' => [
        [['color' => '#000000'], ['color' => '#333333'], ['color' => '#666666'], ['color' => '#ffffff']],
        'top-left-bottom-right',
        'linear-gradient(to bottom right, #000000 0%, #333333 33.3333%, #666666 66.6667%, #FFFFFF 100%)',
    ],
    'top-right-bottom-left drops unsafe colors' => [
        [['color' => '#000000'], ['color' => 'red; color: blue'], ['color' => '#ffffff']],
        'top-right-bottom-left',
        'linear-gradient(to bottom left, #000000 0%, #FFFFFF 100%)',
    ],
    'insufficient colors' => [
        [['color' => '#000000']],
        null,
        null,
    ],
    'unsupported direction falls back' => [
        [['color' => '#000000'], ['color' => '#111111']],
        'unsupported',
        'linear-gradient(to bottom, #000000 0%, #111111 100%)',
    ],
    'four-color maximum' => [
        [['color' => '#000000'], ['color' => '#111111'], ['color' => '#222222'], ['color' => '#333333'], ['color' => '#444444']],
        null,
        'linear-gradient(to bottom, #000000 0%, #111111 33.3333%, #222222 66.6667%, #333333 100%)',
    ],
]);

it('normalizes localized buttons', function () {
    $buttons = ButtonGroup::normalize([
        [
            'label' => ['en' => 'Primary'],
            'url' => ['en' => '/start'],
            'style' => 'primary',
        ],
        [
            'label' => ['en' => 'External'],
            'url' => ['en' => 'https://example.com/path'],
            'style' => 'link',
            'open_in_new_tab' => true,
        ],
        [
            'label' => ['en' => 'Fallback'],
            'url' => ['en' => '#details'],
            'style' => 'unsupported',
        ],
        [
            'label' => ['en' => 'Unsafe'],
            'url' => ['en' => 'javascript:alert(1)'],
            'style' => 'primary',
        ],
        [
            'label' => ['fr' => 'Absent'],
            'url' => ['fr' => '/absent'],
            'style' => 'primary',
        ],
    ], 'light', 'en');

    expect(array_column($buttons, 'label'))->toBe(['Primary', 'External', 'Fallback'])
        ->and($buttons[0]['style'])->toBe('primary')
        ->and($buttons[0]['classes'])->toContain('bg-wcms-button-light')
        ->and($buttons[1]['target'])->toBe('_blank')
        ->and($buttons[1]['rel'])->toBe('noopener noreferrer')
        ->and($buttons[2]['style'])->toBe('secondary')
        ->and($buttons[2]['target'])->toBeNull()
        ->and($buttons[2]['rel'])->toBeNull();
});

it('accepts supported button URLs', function (string $url) {
    $normalized = ButtonGroup::normalize([[
        'label' => ['en' => 'Allowed'],
        'url' => ['en' => $url],
    ]], locale: 'en');

    expect($normalized[0]['url'] ?? null)->toBe($url);
})->with(['mailto:team@example.com', 'tel:+123456789', '../about', '?page=2']);

it('rejects unsafe button URLs', function (string $url) {
    expect(ButtonGroup::normalize([[
        'label' => ['en' => 'Rejected'],
        'url' => ['en' => $url],
    ]], locale: 'en'))->toBe([]);
})->with(['data:text/html,test', 'ftp://example.com', "https://example.com/\nheader"]);

it('renders an escaped button group', function () {
    $renderedButtons = view('twill-wcms::site.components.button-group', [
        'buttons' => ButtonGroup::normalize([[
            'label' => ['en' => '<script>alert(1)</script>'],
            'url' => ['en' => 'https://example.com/?one=1&two=2'],
            'style' => 'secondary',
            'open_in_new_tab' => true,
        ]], 'dark', 'en'),
    ])->render();

    expect($renderedButtons)
        ->toContain('wcms-button-group', 'flex-wrap', 'focus-visible:outline-2', 'target="_blank"', 'rel="noopener noreferrer"', '&lt;script&gt;', 'one=1&amp;two=2')
        ->not->toContain('<script>');
});

it('emits no wrapper for an empty button group', function () {
    expect(view('twill-wcms::site.components.button-group', ['buttons' => []])->render())->toBe('');
});

it('renders themed button classes', function (string $theme, string $style, string $expectedClass) {
    $themed = ButtonGroup::normalize([[
        'label' => ['en' => ucfirst($style)],
        'url' => ['en' => '/'.$style],
        'style' => $style,
    ]], $theme, 'en');

    expect(view('twill-wcms::site.components.button-group', ['buttons' => $themed])->render())
        ->toContain($expectedClass, 'focus-visible:outline-2');
})->with([
    ['dark', 'primary', 'bg-wcms-button-dark'],
    ['dark', 'secondary', 'border-wcms-button-dark'],
    ['dark', 'link', 'underline-offset-4'],
    ['light', 'primary', 'bg-wcms-button-light'],
    ['light', 'secondary', 'border-wcms-button-light'],
    ['light', 'link', 'text-wcms-button-light'],
    ['inherit', 'primary', 'wcms-text-light:bg-wcms-button-light'],
    ['inherit', 'secondary', 'wcms-text-light:border-wcms-button-light'],
    ['inherit', 'link', 'wcms-text-light:text-wcms-button-light'],
]);

it('gives every style the same size', function (string $theme) {
    $button = ['label' => ['en' => 'A'], 'url' => ['en' => '/a']];
    $size = fn (array $normalized): array => array_values(preg_grep('/^(p[xytrbl]?-|border-\d|gap-|text-(xs|sm|base|lg)$)/', explode(' ', $normalized['classes'])) ?: []);
    $sizes = array_map($size, ButtonGroup::normalize(array_map(fn (string $style): array => ['style' => $style] + $button, array_keys(ButtonGroup::STYLES)), $theme, 'en'));

    expect($sizes)->toBe(array_fill(0, 3, ['gap-2', 'border-2', 'px-6', 'py-2.5', 'text-sm']));
})->with(['dark', 'light', 'inherit']);

it('gives each button its own radius', function (mixed $radius, string $class) {
    $button = ['label' => ['en' => 'A'], 'url' => ['en' => '/a']];
    $buttons = ButtonGroup::normalize([['radius' => $radius] + $button, ['radius' => 'lg'] + $button], locale: 'en');

    expect(explode(' ', $buttons[0]['classes']))->toContain($class)
        ->and(explode(' ', $buttons[1]['classes']))->toContain('rounded-lg');
})->with([
    ['none', 'rounded-none'],
    ['2xl', 'rounded-2xl'],
    ['full', 'rounded-full'],
    'missing' => [null, 'rounded-sm'],
    'unsupported' => ['huge', 'rounded-sm'],
]);

it('renders a decorative icon on the chosen side of the label', function (?string $position, string $pattern) {
    $html = view('twill-wcms::site.components.button-group', ['buttons' => ButtonGroup::normalize([[
        'label' => ['en' => 'Home'],
        'url' => ['en' => '/'],
        'icon_key' => 'lucide:house',
        'icon_position' => $position,
    ]], locale: 'en')])->render();

    expect($html)->toMatch($pattern)->toContain('aria-hidden="true"');
})->with([
    ['left', '/<svg.*<\/svg>Home<\/a>/s'],
    ['right', '/>Home<svg.*<\/svg><\/a>/s'],
    'missing' => [null, '/<svg.*<\/svg>Home<\/a>/s'],
]);

it('renders only the label without a registered icon', function (?string $icon) {
    $html = view('twill-wcms::site.components.button-group', ['buttons' => ButtonGroup::normalize([[
        'label' => ['en' => 'Home'],
        'url' => ['en' => '/'],
        'icon_key' => $icon,
    ]], locale: 'en')])->render();

    expect($html)->toContain('>Home</a>')->not->toContain('<svg');
})->with([null, '', 'removed:house']);

it('omits malformed stored button items', function () {
    expect(ButtonGroup::normalize([null, 'malformed', new stdClass], locale: 'en'))->toBe([]);
});
