<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Components\Blocks\PostsArchive;
use Illuminate\Support\Facades\Validator;

it('discovers the Posts Archive component exactly once', function () {
    $blocks = TwillBlocks::getBlocks()->where('name', 'posts-archive');

    expect($blocks)->toHaveCount(1)
        ->and(ltrim($blocks->first()->componentClass, '\\'))->toBe(PostsArchive::class)
        ->and($blocks->first()->title)->toBe('Posts Archive');
});

describe('Posts Archive form', function () {
    beforeEach(function () {
        $this->form = TwillBlocks::getBlocks()->where('name', 'posts-archive')->first()->renderForm()->render();
        $this->connected = function (string $values): string {
            $matched = preg_match(
                '/<a17-connectorfield\b(?=[^>]*field-name="fieldName\(\'posts_archive_source\'\)")(?=[^>]*required-field-values='.preg_quote($values, '/').')(?=[^>]*:keep-alive="true")[^>]*>(.*?)<\/a17-connectorfield>/s',
                $this->form,
                $connected,
            );
            expect($matched)->toBe(1);

            return $connected[1];
        };
    });

    it('translates only the title and description', function () {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);

        expect($locales[0])->toHaveCount(2)
            ->and($locales[0][0])->toContain("fieldName('posts_archive_title')")
            ->and($locales[0][1])->toContain("fieldName('posts_archive_description')");
    });

    it('offers no media in the description', function () {
        preg_match_all('/<a17-locale\b[^>]*>/s', $this->form, $locales);
        preg_match('/options: (\{.*?\}\}),/s', html_entity_decode($locales[0][1]), $options);

        expect(json_decode($options[1] ?? '', true, flags: JSON_THROW_ON_ERROR)['modules']['toolbar'])
            ->toBe(['bold', 'italic', 'underline', 'link', 'bullet', 'ordered']);
    });

    it('defaults Source to Selected posts', function () {
        preg_match('/<a17-vselect\b[^>]*fieldName\(\'posts_archive_source\'\)[^>]*>/s', $this->form, $select);
        preg_match('/:options=\'([^\']*)\'/s', $select[0] ?? '', $options);

        expect(array_column(json_decode(html_entity_decode($options[1] ?? ''), true, flags: JSON_THROW_ON_ERROR), 'value'))
            ->toBe(['selected', 'category', 'featured'])
            ->and($select[0])->toContain(':selected="{&quot;value&quot;:&quot;selected&quot;,&quot;label&quot;:&quot;Selected posts&quot;}"');
    });

    it('shows a browser of up to 12 Posts for Selected posts', function () {
        expect(($this->connected)('"\'selected\'"'))
            ->toContain("fieldName('posts')", ':max="12"', '/posts/browser', ':draggable="true"')
            ->not->toContain('postCategories', 'posts_archive_count');
    });

    it('shows one category for Category', function () {
        expect(($this->connected)('"\'category\'"'))
            ->toContain("fieldName('postCategories')", ':max="1"', '/postCategories/browser')
            ->not->toContain("fieldName('posts')", 'posts_archive_count');
    });

    it('shows a number of posts for Category and Featured posts', function () {
        expect(($this->connected)('\'["category","featured"]\''))
            ->toContain("fieldName('posts_archive_count')", ':min="1"', ':max="12"')
            ->not->toContain("fieldName('posts')", "fieldName('postCategories')");
    });

    it('shows validation messages for both browsers', function (string $field) {
        expect($this->form)->toContain('<a17-inputframe :name="fieldName(\''.$field.'\')">');
    })->with(['posts', 'postCategories']);

    it('keeps layout, spacing and advanced settings in tabs after the content', function () {
        $offsets = array_map(fn (string $needle): int|false => strpos($this->form, $needle), [
            "fieldName('posts_archive_title')",
            "fieldName('posts_archive_description')",
            "fieldName('posts_archive_source')",
            'Block settings',
            '<template slot="layout">',
            "fieldName('posts_archive_layout')",
            '<template slot="spacing">',
            "fieldName('posts_archive_padding_top')",
            "fieldName('posts_archive_margin_left')",
            '<template slot="advanced">',
            "fieldName('posts_archive_anchor')",
            "fieldName('posts_archive_html_classes')",
        ]);
        $sorted = $offsets;
        sort($sorted);

        expect($offsets)->not->toContain(false)->toBe($sorted);
    });
});

it('validates layout', function (string $value, bool $passes) {
    expect(Validator::make(['posts_archive_layout' => $value], (new PostsArchive)->getValidationRules())->passes())->toBe($passes);
})->with([
    ['vertical', true],
    ['carousel', false],
]);
