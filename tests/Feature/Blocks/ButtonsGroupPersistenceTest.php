<?php

use A17\Twill\Helpers\BlockRenderer;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Illuminate\Database\Eloquent\RelationNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

require_once dirname(__DIR__, 2).'/support/buttons-group.php';
require_once dirname(__DIR__, 2).'/support/linkable-module.php';

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->page = postsArchivePage([]);
    $this->save = fn (array $block) => $this->twillRequest('PUT', "pages/{$this->page->id}", postsArchiveFields([$block]));
    $this->render = fn (): DOMXPath => htmlXPath(Page::query()->findOrFail($this->page->id)->renderBlocks());
    $this->hrefs = fn (): array => array_map(fn (DOMNode $href): ?string => $href->nodeValue, iterator_to_array(($this->render)()->query('//a/@href'), false));
});

it('keeps buttons, their order and the settings after reopening, without reporting an error', function () {
    Exceptions::fake();
    $post = postsArchivePost('Linked post');
    $target = siteSettingsPage('Linked page');
    $filled = [
        'label' => ['en' => 'Read'],
        'style' => 'primary',
        'radius' => 'full',
        'icon_key' => 'lucide:house',
        'icon_position' => 'right',
    ];
    $settings = [
        'buttons_group_alignment' => 'center',
        'buttons_group_padding_top' => 'pt-4',
        'buttons_group_anchor' => 'cta',
        'buttons_group_html_classes' => 'featured',
    ];
    ($this->save)(buttonsGroupBlock([buttonsGroupButton($filled, $post), buttonsGroupButton(linked: $target), buttonsGroupButton()], $settings))->assertOk();

    $block = buttonsGroupSaved($this->page);
    $children = buttonsGroupSavedButtons($this->page);
    $html = stripslashes(html_entity_decode((string) $this->twillRequest('GET', "pages/{$this->page->id}/edit", json: false)->assertOk()->getContent()));

    expect($block->content)->toMatchArray($settings)
        ->and($children)->toHaveCount(3)
        ->and($children[0]->content)->toMatchArray($filled)
        ->and($children[0]->getRelated('linkables')->first()?->is($post))->toBeTrue()
        ->and($children[1]->getRelated('linkables')->first()?->is($target))->toBeTrue()
        ->and($html)->toContain("blocks[{$children[0]->getKey()}][linkables]", "/posts/{$post->id}/edit", "/pages/{$target->id}/edit")
        ->and(($this->hrefs)())->toBe(['/blog/linked-post', $target->permalinkPath('en'), '/start']);
    Exceptions::assertNothingReported();
});

it('saves incomplete drafts', function (array $buttons) {
    ($this->save)(buttonsGroupBlock($buttons, ['buttons_group_anchor' => 'kept']))->assertOk();

    expect(buttonsGroupSaved($this->page)->input('buttons_group_anchor'))->toBe('kept');
})->with([
    'no buttons' => [[]],
    'empty button' => [fn () => [buttonsGroupButton(['label' => [], 'url' => []])]],
    'no content' => [fn () => [buttonsGroupButton(['destination_type' => 'entity'])]],
]);

it('rejects a seventh button', function (?string $parent, ?string $editor) {
    $group = buttonsGroupBlock(array_map(fn (): array => buttonsGroupButton(), range(1, 7)));
    $block = $parent ? submittedBlock($parent, blocks: [$editor => [$group]]) : $group;

    ($this->save)($block)->assertStatus(422)->assertJsonPath('blocks', ['Buttons Group: add at most 6 buttons.']);

    expect(Page::query()->findOrFail($this->page->id)->blocks()->count())->toBe(0);
})->with(['top level' => [null, null], 'Group' => ['group', 'group_items']]);

it('rejects icons that are not registered', function (string $name, string $repeater, mixed $icon) {
    $button = buttonsGroupButton(['icon_key' => $icon]);

    ($this->save)(submittedBlock($name, blocks: [$repeater => [$button]]))
        ->assertStatus(422)
        ->assertJsonPath("blocks[{$button['id']}][icon_key]", ['Select a registered icon.']);

    expect(Page::query()->findOrFail($this->page->id)->blocks()->count())->toBe(0);
})->with([['buttons-group', 'buttons_group_buttons'], ['banner', 'banner_buttons']])->with(['lucide:not-an-icon', '<svg></svg>', [['lucide:house']]]);

it('uses only the chosen destination and keeps the other value', function () {
    $button = buttonsGroupButton(['destination_type' => 'url'], postsArchivePost('Kept'));
    ($this->save)(buttonsGroupBlock([$button]))->assertOk();

    expect(($this->hrefs)())->toBe(['/start'])
        ->and(buttonsGroupSavedButtons($this->page)[0]->getRelated('linkables'))->toHaveCount(1);
});

it('leaves out buttons whose content is unavailable, until it is available again', function () {
    $post = postsArchivePost('Linked');
    ($this->save)(buttonsGroupBlock([buttonsGroupButton(linked: $post), buttonsGroupButton()]))->assertOk();

    $post->forceFill(['published' => false])->save();
    expect(($this->hrefs)())->toBe(['/start']);

    $post->forceFill(['published' => true])->save();
    expect(($this->hrefs)())->toBe(['/blog/linked', '/start']);

    app()->setLocale('vi');
    expect(($this->hrefs)())->toBe([]);

    app()->setLocale('en');
    $post->delete();
    expect(($this->hrefs)())->toBe(['/start']);
});

it('leaves out content whose module is not registered', function (string $type) {
    ($this->save)(buttonsGroupBlock([buttonsGroupButton(linked: postsArchivePost('Linked')), buttonsGroupButton()]))->assertOk();
    DB::table('twill_related')->where('browser_name', 'linkables')->update(['related_type' => $type]);

    expect(($this->hrefs)())->toBe(['/start']);
})->with(['App\Models\Gone', PostTag::class]);

it('follows a changed slug', function () {
    $post = postsArchivePost('Linked');
    ($this->save)(buttonsGroupBlock([buttonsGroupButton(linked: $post)]))->assertOk();
    $post->slugs()->update(['slug' => 'moved']);

    expect(($this->hrefs)())->toBe(['/blog/moved']);
});

it('reports a linkable module that fails and leaves the button out', function (LinkableModule $module, string $exception) {
    Exceptions::fake();
    ($this->save)(buttonsGroupBlock([buttonsGroupButton(linked: $this->page), buttonsGroupButton()]))->assertOk();
    $registry = new LinkableModuleRegistry;
    $registry->register($module);
    app()->instance(LinkableModuleRegistry::class, $registry);

    expect(($this->hrefs)())->toBe(['/start']);
    Exceptions::assertReported($exception);
})->with([
    'URL' => [fn () => linkableModuleStub(Page::class, 'pages', url: fn () => throw new LogicException('Broken module')), LogicException::class],
    'relations' => [fn () => linkableModuleStub(Page::class, 'pages', eagerLoads: ['misspelt']), RelationNotFoundException::class],
]);

it('previews unsaved content selections in the block editor', function (string $name, string $repeater) {
    $old = postsArchivePost('Old');
    $new = postsArchivePost('New');
    $button = buttonsGroupButton(linked: $old);
    $block = submittedBlock($name, blocks: [$repeater => [$button]]);
    $preview = fn (array $block): string => BlockRenderer::fromCmsArray($block)->render();
    expect($preview($block))->toContain('href="/blog/old"');

    ($this->save)($block)->assertOk();
    $saved = $this->page->newQuery()->findOrFail($this->page->id)->blocks()->where('type', 'button')->firstOrFail();
    $changed = buttonsGroupButton(linked: $new);
    $block['blocks'][$repeater] = [['id' => $saved->getKey()] + $changed, buttonsGroupButton(linked: $old)];

    expect($preview($block))->toMatch('~href="/blog/new".*href="/blog/old"~s');
})->with([['buttons-group', 'buttons_group_buttons'], ['banner', 'banner_buttons']]);
