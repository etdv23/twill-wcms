<?php

use A17\Twill\Facades\TwillBlocks;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $pages = app(PageRepository::class);
    $base = ['title' => ['en' => 'Page'], 'languages' => [['value' => 'en', 'published' => true]]];
    $emptyAccordion = [
        'id' => 40000001,
        'type' => TwillBlocks::findByName('accordion')->component,
        'is_repeater' => false,
        'editor_name' => 'default',
        'content' => [],
        'blocks' => [],
        'medias' => [],
    ];
    $this->invalid = $pages->create($base + ['blocks' => [$emptyAccordion]]);
    $this->valid = $pages->create($base);
});

it('rejects the listing publish toggle for a Page whose accordion cannot be published', function () {
    $toggle = $this->twillRequest('PUT', 'pages/publish', ['id' => $this->invalid->id, 'active' => false]);

    expect((string) $toggle->getContent())->toContain('Accordion requires')
        ->and($this->invalid->fresh()->published)->toBeFalsy();
});

it('publishes a valid Page from the listing toggle', function () {
    $this->twillRequest('PUT', 'pages/publish', ['id' => $this->valid->id, 'active' => false])->assertOk();

    expect($this->valid->fresh()->published)->toBeTruthy();
});

it('rejects a bulk publication that includes an invalid Page', function () {
    $this->twillRequest('POST', 'pages/bulkPublish', ['ids' => "{$this->valid->id},{$this->invalid->id}", 'publish' => true]);

    expect(Page::query()->whereKey([$this->valid->id, $this->invalid->id])->where('published', true)->exists())->toBeFalse();
});
