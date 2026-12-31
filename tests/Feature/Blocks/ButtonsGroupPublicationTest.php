<?php

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

require_once dirname(__DIR__, 2).'/support/buttons-group.php';

const BUTTONS_GROUP_EMPTY = 'Buttons Group: add at least one button before publishing.';

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->owner = fn (string $module, array $blocks): Page|Post => $module === 'pages'
        ? postsArchivePage($blocks)
        : app(PostRepository::class)->create(postsArchiveFields($blocks));
    $this->publish = fn (string $module, Page|Post $owner, array $blocks, array $fields = []) => $this
        ->twillRequest('PUT', "$module/{$owner->id}", $fields + postsArchiveFields($blocks, true));
});

dataset('button owners', ['pages' => ['pages', 'default'], 'posts' => ['posts', 'after_content']]);

$url = 'Button 1: enter a relative path, fragment, http(s), mailto:, or tel: link (en).';
dataset('incomplete buttons', [
    'label' => [['label' => ['en' => ' ']], ['blocks.%s[label][en]', 'blocks.%s[label][vi]'], 'Button 1: enter a label (en).'],
    'URL' => [['url' => []], ['blocks.%s[url][en]', 'blocks.%s[url][vi]'], $url],
    'unsafe URL' => [['url' => ['en' => 'javascript:alert(1)']], ['blocks.%s[url][en]', 'blocks.%s[url][vi]'], $url],
    'content' => [['destination_type' => 'entity'], ['blocks[%s][linkables]'], 'Button 1: select content before publishing.'],
]);

it('rejects publishing an incomplete button on its field', function (string $module, string $editor, array $content, array $fields, string $message) {
    $button = buttonsGroupButton($content);
    $block = buttonsGroupBlock([$button], editor: $editor);
    $owner = ($this->owner)($module, [$block]);

    ($this->publish)($module, $owner, [$block])->assertStatus(422)->assertExactJson(
        array_fill_keys(array_map(fn (string $field): string => sprintf($field, $button['id']), $fields), [$message]),
    );

    expect($owner->fresh()->published)->toBeFalsy();
})->with('button owners')->with('incomplete buttons');

it('rejects publishing an empty group', function (string $module, string $editor) {
    $block = buttonsGroupBlock(editor: $editor);
    $owner = ($this->owner)($module, [$block]);

    ($this->publish)($module, $owner, [$block])->assertStatus(422)->assertJsonPath('blocks', [BUTTONS_GROUP_EMPTY]);

    expect($owner->fresh()->published)->toBeFalsy();
})->with('button owners');

it('publishes complete buttons, also with unavailable content', function (string $module, string $editor) {
    $owner = ($this->owner)($module, []);
    $draft = postsArchivePost('Draft', ['published' => false]);

    ($this->publish)($module, $owner, [buttonsGroupBlock([buttonsGroupButton(), buttonsGroupButton(['url' => []], $draft)], editor: $editor)])->assertOk();

    expect($owner->fresh()->published)->toBeTruthy();
})->with('button owners');

it('requires a label and URL only in the published locales', function (string $module, string $editor, array $content, bool $vietnamese, ?string $message) {
    $languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => $vietnamese]];
    $fields = ['languages' => $languages, 'title' => ['en' => 'Owner', 'vi' => 'Trang'], 'slug' => ['en' => 'owner', 'vi' => 'trang']];
    $owner = ($this->owner)($module, []);
    $button = buttonsGroupButton($content);
    $response = ($this->publish)($module, $owner, [buttonsGroupBlock([$button], editor: $editor)], $fields);

    $message === null
        ? $response->assertOk()
        : expect(array_column($response->assertStatus(422)->json(), 0))->toBe([$message, $message]);
    expect((bool) $owner->fresh()->published)->toBe($message === null);
})->with('button owners')->with([
    'label missing in a published locale' => [['url' => ['en' => '/a', 'vi' => '/b']], true, 'Button 1: enter a label (vi).'],
    'URL missing in a published locale' => [['label' => ['en' => 'A', 'vi' => 'B']], true, 'Button 1: enter a relative path, fragment, http(s), mailto:, or tel: link (vi).'],
    'missing in an unpublished locale' => [[], false, null],
]);

it('checks the first locale when every language is unticked, as Twill publishes it', function (string $module, string $editor) {
    $owner = ($this->owner)($module, []);
    $owner->translations()->update(['active' => false]);
    $owner->translateOrNew('vi')->fill(['title' => 'Trang', 'active' => true])->save();
    $fields = ['languages' => [['value' => 'en', 'published' => false], ['value' => 'vi', 'published' => false]]];
    $onlyIn = fn (string $locale): array => [buttonsGroupBlock([buttonsGroupButton(['label' => [$locale => 'A'], 'url' => [$locale => '/a']])], editor: $editor)];

    $rejected = ($this->publish)($module, $owner, $onlyIn('vi'), $fields)->assertStatus(422);
    $accepted = ($this->publish)($module, $owner, $onlyIn('en'), $fields);

    // Twill leaves the slug of an unticked language inactive, so a Post is still rejected for its slug.
    expect((string) $rejected->getContent())->toContain('Button 1: enter a label (en).')
        ->and((string) $accepted->getContent())->not->toContain('Button 1');
})->with('button owners');

it('rejects removing a label from published content', function (string $module, string $editor) {
    $owner = ($this->owner)($module, []);
    $button = buttonsGroupButton();
    $block = buttonsGroupBlock([$button], editor: $editor);
    ($this->publish)($module, $owner, [$block])->assertOk();

    $block['blocks']['buttons_group_buttons'][0]['content']['label'] = ['en' => ''];
    ($this->publish)($module, $owner, [$block])->assertStatus(422);

    expect(buttonsGroupSavedButtons($owner)[0]->content['label'])->toBe(['en' => 'Start']);
})->with('button owners');

it('rejects an incomplete button in a nested group', function (string $module, string $editor, Closure $nest) {
    $block = $nest($editor);
    $owner = ($this->owner)($module, [$block]);

    ($this->publish)($module, $owner, [$block])->assertStatus(422);
    $listing = $this->twillRequest('PUT', "$module/publish", ['id' => $owner->id, 'active' => false]);

    expect((string) $listing->getContent())->toContain('Button 1: enter a label (en).')
        ->and($owner->fresh()->published)->toBeFalsy();
})->with('button owners')->with([
    'Group' => [fn (string $editor): array => submittedBlock('group', blocks: ['group_items' => [
        buttonsGroupBlock([buttonsGroupButton(['label' => []])], editor: $editor),
    ]], editor: $editor)],
    'Grid column' => [fn (string $editor): array => submittedBlock('grid', blocks: ['grid_items' => [
        submittedBlock('grid-column', blocks: ['grid_column_items' => [
            buttonsGroupBlock([buttonsGroupButton(['label' => []])], editor: $editor),
        ]], editor: $editor),
    ]], editor: $editor)],
]);

it('checks saved buttons when publishing from the listing, alone or in bulk', function (string $module, string $editor, array $content, array $fields, string $message) {
    $incomplete = ($this->owner)($module, [buttonsGroupBlock([buttonsGroupButton($content)], editor: $editor)]);
    $complete = ($this->owner)($module, [buttonsGroupBlock([buttonsGroupButton(), buttonsGroupButton(linked: postsArchivePost('Linked'))], editor: $editor)]);

    $single = $this->twillRequest('PUT', "$module/publish", ['id' => $incomplete->id, 'active' => false]);
    $bulk = $this->twillRequest('POST', "$module/bulkPublish", ['ids' => "{$complete->id},{$incomplete->id}", 'publish' => true]);

    expect($single->json('message') ?? (string) $single->getContent())->toContain($message)
        ->and($bulk->json('message') ?? (string) $bulk->getContent())->toContain($message)
        ->and($incomplete->fresh()->published)->toBeFalsy()
        ->and($complete->fresh()->published)->toBeFalsy();

    $this->twillRequest('PUT', "$module/publish", ['id' => $complete->id, 'active' => false])->assertOk();
    expect($complete->fresh()->published)->toBeTruthy();
})->with('button owners')->with('incomplete buttons');

it('still publishes a Banner with incomplete buttons', function (string $module, string $editor) {
    $owner = ($this->owner)($module, []);
    $banner = submittedBlock('banner', blocks: ['banner_buttons' => [buttonsGroupButton(['label' => [], 'url' => []])]], editor: $editor);

    ($this->publish)($module, $owner, [$banner])->assertOk();

    expect($owner->fresh()->published)->toBeTruthy();
})->with('button owners');
