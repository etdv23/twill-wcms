<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

/*
 * Twill's admin checks one list per editor name both when adding a block and when moving it to another
 * editor, so these lists are what enforces the nesting rules.
 */

/**
 * @return array<string, list<string>> Offered component names by editor name.
 */
function blocksNestingAvailable(string $html): array
{
    preg_match_all("/availableBlocks\\['([^']+)'\\]\\s*=\\s*(\\[.*?\\])\\s*\\n/s", $html, $matches, PREG_SET_ORDER);
    $available = [];

    foreach ($matches as [, $editor, $json]) {
        $available[$editor] = array_column(json_decode($json, true, flags: JSON_THROW_ON_ERROR), 'component');
    }

    return $available;
}

/**
 * @return list<string>
 */
function blocksNestingComponents(string ...$names): array
{
    return array_map(fn (string $name): string => TwillBlocks::findByName($name)->component, array_values($names));
}

/**
 * @return array<string, mixed>
 */
function blocksNestingFields(): array
{
    return ['title' => ['en' => 'Nesting'], 'languages' => publishedLanguages('en')];
}

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->available = function (string $module, int $id): array {
        $response = $this->twillRequest('GET', "$module/$id/edit", json: false)->assertOk();

        return blocksNestingAvailable((string) $response->getContent());
    };
});

dataset('forms', [
    'Page' => ['pages', fn () => app(PageRepository::class)->create(blocksNestingFields())],
    'Post' => ['posts', fn () => app(PostRepository::class)->create(blocksNestingFields())],
]);

it('limits the blocks of every nested editor', function (string $module, Page|Post $item) {
    $available = ($this->available)($module, $item->id);
    [$group, $grid, $column, $image, $richText] = blocksNestingComponents('group', 'grid', 'grid-column', 'image', 'text');

    expect($available['grid_items'])->toBe([$column])
        ->and($available['grid_column_items'])->toContain($group, $image, $richText)->not->toContain($grid)->not->toContain($column)
        ->and($available['group_items'])->toContain($image, $richText)
        ->not->toContain($group)->not->toContain($grid)->not->toContain($column);
})->with('forms');

it('offers Grid but not Grid column at the top level', function (string $module, Page|Post $item) {
    $editor = $module === 'pages' ? 'default' : Post::AFTER_CONTENT_EDITOR;
    [$grid, $column] = blocksNestingComponents('grid', 'grid-column');

    expect(($this->available)($module, $item->id)[$editor])->toContain($grid)->not->toContain($column);
})->with('forms');

it('offers self-contained blocks at the top level, in Group and in Grid column', function (string $module, Page|Post $item, string $name) {
    $available = ($this->available)($module, $item->id);
    [$component] = blocksNestingComponents($name);

    expect($available[$module === 'pages' ? 'default' : Post::AFTER_CONTENT_EDITOR])->toContain($component)
        ->and($available['group_items'])->toContain($component)
        ->and($available['grid_column_items'])->toContain($component)
        ->and($available['grid_items'])->not->toContain($component);
})->with('forms')->with(['posts-archive', 'buttons-group', 'embed']);

it('renders saved columns in order inside the Grid, whatever their span', function () {
    $page = app(PageRepository::class)->create(blocksNestingFields() + ['blocks' => [
        submittedBlock('grid', ['desktop_columns' => 'lg:grid-cols-4'], ['grid_items' => [
            submittedBlock('grid-column', ['anchor' => 'main', 'desktop_span' => 'lg:col-span-8'], ['grid_column_items' => [
                submittedBlock('group', ['anchor' => 'first']),
                submittedBlock('group', ['anchor' => 'second']),
            ]]),
            submittedBlock('grid-column', ['anchor' => 'empty', 'desktop_span' => 'lg:col-span-4']),
        ]]),
    ]]);

    $document = new DOMDocument;
    @$document->loadHTML(Page::query()->findOrFail($page->id)->renderBlocks());
    $xpath = new DOMXPath($document);
    $attributes = fn (string $query): array => array_map(fn (DOMNode $node): string => $node->nodeValue, iterator_to_array($xpath->query($query)));
    $grid = '//*[contains(concat(" ", @class, " "), " twill-block-grid ")]';

    expect($attributes("$grid/*/@id"))->toBe(['main', 'empty'])
        ->and($attributes("$grid/*[@id='main']/*/@id"))->toBe(['first', 'second'])
        ->and($attributes("$grid/*[@id='main']/@class")[0])->toContain('lg:col-span-8');
});

it('sanitizes translated iframe embeds in nested Rich Text blocks and their revisions', function () {
    $content = '<p>Before</p><iframe src="https://player.example/embed/123" srcdoc="injected"></iframe>'
        .'<iframe src="/invalid"></iframe><p>After</p>';
    $fields = blocksNestingFields() + ['blocks' => [
        submittedBlock('group', blocks: ['group_items' => [
            submittedBlock('text', ['richtext_text' => ['en' => $content, 'vi' => '<p>Tiếng Việt</p>']]),
        ]]),
    ]];
    $repository = app(PageRepository::class);
    $page = $repository->create($fields);
    $stored = $page->blocks()->where('type', 'text')->firstOrFail()->content['richtext_text'];
    $payload = json_decode($page->revisions()->firstOrFail()->getAttribute('payload'), true, flags: JSON_THROW_ON_ERROR);

    expect($stored['en'])->toContain('<p>Before</p>', 'src="https://player.example/embed/123"', 'sandbox="allow-scripts allow-presentation"', '<p>After</p>')
        ->not->toContain('srcdoc', '/invalid')
        ->and($stored['vi'])->toBe('<p>Tiếng Việt</p>')
        ->and($payload['blocks'][0]['blocks']['group_items'][0]['content']['richtext_text'])->toBe($stored);

    $preview = $repository->preview($page->id, $fields);
    expect($preview->blocks->firstWhere('type', 'text')->content['richtext_text'])->toBe($stored);
});
