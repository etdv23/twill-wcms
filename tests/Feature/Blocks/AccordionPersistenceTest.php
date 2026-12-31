<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Validation\ValidationException;

function blocksAccordionPersistenceBlock(string $name, array $content = [], array $blocks = []): array
{
    return submittedBlock($name, $content, $blocks, repeater: $name === 'accordion_item');
}

function blocksAccordionPersistenceExpectError(Closure $save, string $message): void
{
    try {
        $save();
    } catch (ValidationException $error) {
        expect($error->getMessage())->toContain($message);

        return;
    }

    test()->fail("Expected validation error: $message");
}

beforeEach(function () {
    config(['translatable.locales' => ['en', 'fr']]);

    $this->repository = app(PageRepository::class);
    $this->item = blocksAccordionPersistenceBlock('accordion_item', [
        'accordion_item_title' => ['en' => 'Question', 'fr' => 'Titre'],
        'accordion_item_content' => [
            'en' => '<p>First <strong>content</strong></p>',
            'fr' => '<p>Premier <strong>contenu</strong></p>',
        ],
    ]);
    $this->empty = blocksAccordionPersistenceBlock('accordion_item');
    $this->settings = [
        'accordion_padding_top' => 'pt-4',
        'accordion_padding_right' => 'pr-2',
        'accordion_padding_bottom' => 'pb-6',
        'accordion_padding_left' => 'pl-8',
        'accordion_margin_top' => 'mt-2',
        'accordion_margin_right' => 'mr-4',
        'accordion_margin_bottom' => 'mb-8',
        'accordion_margin_left' => 'ml-12',
        'accordion_anchor' => 'help',
        'accordion_html_classes' => 'questions',
        'accordion_output_faq_schema' => true,
    ];
    $this->data = [
        'published' => false,
        'title' => ['en' => 'Accordion', 'fr' => 'Accordéon'],
        'languages' => publishedLanguages('en', 'fr'),
        'blocks' => [blocksAccordionPersistenceBlock('accordion', $this->settings, ['accordion_items' => [$this->empty, $this->item]])],
    ];
    $this->page = $this->repository->create($this->data);

    $this->publishWithItem = function (): array {
        $data = $this->data;
        $data['published'] = true;
        $data['blocks'][0]['blocks']['accordion_items'] = [$this->item];
        $this->repository->update($this->page->id, $data);

        return $data;
    };
});

it('keeps the shared parent settings after reload', function () {
    expect($this->page->fresh()->blocks->firstWhere('type', 'accordion')->content)->toEqual($this->settings);
});

it('keeps the translated title and content of a reordered item', function () {
    $data = $this->data;
    $data['blocks'][0]['content']['accordion_output_faq_schema'] = false;
    $data['blocks'][0]['blocks']['accordion_items'] = [$this->item, $this->empty];
    $this->repository->update($this->page->id, $data);

    $parent = $this->page->fresh()->blocks->firstWhere('type', 'accordion');
    $first = $parent->children->first();

    expect($parent->content['accordion_output_faq_schema'])->toBeFalse()
        ->and($parent->children)->toHaveCount(2)
        ->and($first->content['accordion_item_title'])->toBe(['en' => 'Question', 'fr' => 'Titre'])
        ->and($first->content['accordion_item_content'])->toBe($this->item['content']['accordion_item_content'])
        ->and($first->children)->toBeEmpty();
});

it('saves an accordion with up to twelve items', function (int $count) {
    $rows = $count === 0 ? [] : array_map(fn () => blocksAccordionPersistenceBlock('accordion_item'), range(1, $count));

    $this->repository->update($this->page->id, [
        ...$this->data,
        'blocks' => [blocksAccordionPersistenceBlock('accordion', [], ['accordion_items' => $rows])],
    ]);

    expect($this->page->fresh()->blocks->where('type', 'accordion_item'))->toHaveCount($count);
})->with([0, 1, 12]);

it('rejects an accordion with more than twelve items', function () {
    $rows = array_map(fn () => blocksAccordionPersistenceBlock('accordion_item'), range(1, 13));
    $payload = [...$this->data, 'blocks' => [blocksAccordionPersistenceBlock('accordion', [], ['accordion_items' => $rows])]];

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $payload), 'at most 12');
});

it('rejects nested blocks inside an item', function () {
    $invalid = $this->item;
    $invalid['blocks']['legacy_content'][] = blocksAccordionPersistenceBlock('group');
    $payload = [...$this->data, 'blocks' => [blocksAccordionPersistenceBlock('accordion', [], ['accordion_items' => [$invalid]])]];

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $payload), 'do not allow nested blocks');
});

it('rejects an item outside an accordion', function () {
    blocksAccordionPersistenceExpectError(
        fn () => $this->repository->update($this->page->id, [...$this->data, 'blocks' => [$this->item]]),
        'belong only',
    );
});

it('refuses to publish a saved draft with an invalid item', function () {
    blocksAccordionPersistenceExpectError(fn () => $this->repository->updateBasic($this->page->id, ['published' => true]), 'item 1: enter a title');
    blocksAccordionPersistenceExpectError(fn () => $this->repository->updateBasic([$this->page->id], ['published' => true]), 'item 1: enter a title');

    expect($this->page->fresh()->published)->toBeFalsy();
});

it('rejects a blank translated title on a published page', function (?string $blank) {
    $invalid = ($this->publishWithItem)();
    $invalid['blocks'][0]['blocks']['accordion_items'][0]['content']['accordion_item_title']['fr'] = $blank;

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $invalid), 'enter a title (fr)');
})->with(['empty' => '', 'whitespace' => '   ', 'null' => null]);

it('rejects blank translated content on a published page', function (string $blank) {
    $invalid = ($this->publishWithItem)();
    $invalid['blocks'][0]['blocks']['accordion_items'][0]['content']['accordion_item_content']['fr'] = $blank;

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $invalid), 'enter content (fr)');
})->with(['empty' => '', 'whitespace' => '   ', 'non-breaking space' => '<p>&nbsp;</p>', 'line break' => '<p><br></p>']);

it('renders accessible, escaped and styled accordions', function () {
    $renderData = ($this->publishWithItem)();
    $renderData['blocks'][0]['content']['accordion_output_faq_schema'] = true;
    $renderData['blocks'][0]['blocks']['accordion_items'][0]['content']['accordion_item_title']['fr'] = '<Question>';
    $this->repository->update($this->page->id, $renderData);
    app()->setLocale('fr');

    $html = $this->page->fresh()->renderBlocks();
    $another = $this->page->fresh()->renderBlocks();
    preg_match('/aria-controls="([^"]+)"/', $html, $panel);

    expect($panel)->toHaveKey(1)
        ->and($html)->toContain('id="'.$panel[1].'"')
        ->and($another)->toBe($html)
        ->and($html)->toContain(
            '&lt;Question&gt;',
            'Premier <strong>contenu</strong>',
            'pt-4 pr-2 pb-6 pl-8 mt-2 mr-4 mb-8 ml-12 questions',
            'id="help"',
        )
        ->not->toContain('FAQPage');
});

it('keeps the public content when an update is rejected', function () {
    $invalid = ($this->publishWithItem)();
    $invalid['blocks'][0]['blocks']['accordion_items'][0]['content']['accordion_item_content']['en'] = '<p> </p>';

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $invalid), 'item 1: enter content');

    $saved = $this->page->fresh()->blocks->firstWhere('type', 'accordion_item');

    expect($this->page->fresh()->published)->toBeTruthy()
        ->and($saved->content['accordion_item_title']['fr'])->toBe('Titre')
        ->and($saved->content['accordion_item_content']['en'])->toBe('<p>First <strong>content</strong></p>');
});

describe('with two valid localized items', function () {
    beforeEach(function () {
        $this->data = ($this->publishWithItem)();
        $this->rows = [$this->item, blocksAccordionPersistenceBlock('accordion_item', [
            'accordion_item_title' => ['en' => 'Another question', 'fr' => 'Autre question'],
            'accordion_item_content' => ['en' => '<p>Another answer</p>', 'fr' => '<p>Autre réponse</p>'],
        ])];
        $this->data['blocks'][0]['blocks']['accordion_items'] = $this->rows;
        $this->repository->update($this->page->id, $this->data);
    });

    it('publishes valid localized rich text items', function () {
        $this->repository->updateBasic($this->page->id, ['published' => false]);
        $this->repository->updateBasic($this->page->id, ['published' => true]);

        expect($this->page->fresh()->published)->toBeTruthy();
    });

    it('renders four preview panels with hashed assets loaded only by the preview page', function () {
        $duplicateItems = array_map(
            fn (array $row): array => blocksAccordionPersistenceBlock('accordion_item', $row['content']),
            array_reverse($this->rows),
        );
        $duplicate = blocksAccordionPersistenceBlock(
            'accordion',
            [...$this->data['blocks'][0]['content'], 'accordion_anchor' => 'other-help'],
            ['accordion_items' => $duplicateItems],
        );
        $this->repository->update($this->page->id, [...$this->data, 'blocks' => [$this->data['blocks'][0], $duplicate]]);

        $preview = view('twill-wcms::site.page', ['item' => $this->page->fresh()])->render();

        preg_match_all('/\bid="([^"]+)"/', $preview, $ids);

        expect($ids[1])->toHaveCount(count(array_unique($ids[1])))
            ->and(substr_count($preview, 'data-twe-target='))->toBe(4)
            ->and($preview)->toMatch('~<script[^>]+src="[^"]*/vendor/etdv/twill-wcms/assets/wcms-preview-[^"]+\.js"~')
            ->and($preview)->toMatch('~<link[^>]+href="[^"]*/vendor/etdv/twill-wcms/assets/tw-[^"]+\.css"~')
            ->and($this->page->fresh()->renderBlocks())->not->toContain('<script');
    });

    it('publishes a page without accordions', function () {
        $this->repository->update($this->page->id, [...$this->data, 'blocks' => []]);

        expect($this->page->fresh()->published)->toBeTruthy()
            ->and($this->page->fresh()->blocks)->toBeEmpty();
    });
});

it('renders item headings at the selected level', function (mixed $level, string $expected) {
    $this->repository->update($this->page->id, ($this->publishWithItem)());
    // Write stored content directly: the editor rejects unsupported levels, but legacy or imported rows may hold them.
    $accordion = $this->page->fresh()->blocks->firstWhere('type', 'accordion');
    $accordion->update(['content' => [...$accordion->content, 'accordion_heading_level' => $level]]);

    $html = $this->page->fresh()->renderBlocks();

    expect($html)->toMatch("~<{$expected} id=\"accordion-[^\"]+-heading-1\">~")
        ->and(substr_count($html, "</{$expected}>"))->toBe(1);
})->with([
    'h3' => ['h3', 'h3'],
    'h4' => ['h4', 'h4'],
    'legacy without a level' => [null, 'h2'],
    'unsupported value' => ['h1', 'h2'],
    'non-string value' => [['h3'], 'h2'],
]);

it('rejects an unsupported item heading level on save', function () {
    $data = ($this->publishWithItem)();
    $data['blocks'][0]['content']['accordion_heading_level'] = 'h1';

    blocksAccordionPersistenceExpectError(fn () => $this->repository->update($this->page->id, $data), 'heading level');
});

it('normalizes the Accordion anchor and additional classes', function () {
    $data = ($this->publishWithItem)();
    $data['blocks'][0]['content']['accordion_anchor'] = 'bad anchor';
    $data['blocks'][0]['content']['accordion_html_classes'] = 'questions "><script> faq';
    $this->repository->update($this->page->id, $data);

    $html = $this->page->fresh()->renderBlocks();

    expect($html)->not->toContain('id="bad anchor"')
        ->not->toContain('<script>')
        ->toContain('ml-12 questions faq"');
});
