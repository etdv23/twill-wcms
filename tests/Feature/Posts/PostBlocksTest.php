<?php

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Helpers\BlockRenderer;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

require_once dirname(__DIR__, 2).'/support/posts-archive.php';

/**
 * @param  array<string, list<array<string, mixed>>>  $blocks
 * @return array<string, mixed>
 */
function postsBlockPayload(string $name, array $blocks = []): array
{
    return submittedBlock($name, blocks: $blocks, editor: Post::AFTER_CONTENT_EDITOR, repeater: $name === 'accordion_item');
}

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $this->fields = ['title' => ['en' => 'Accordion test'], 'languages' => publishedLanguages('en')];
    $this->twillRequest('POST', 'posts', $this->fields)->assertOk();
    $this->post = Post::query()->latest('id')->firstOrFail();
    $this->saveIncompleteAccordion = fn () => $this->twillRequest('PUT', "posts/{$this->post->id}", $this->fields + [
        'blocks' => [postsBlockPayload('accordion', ['accordion_items' => [postsBlockPayload('accordion_item')]])],
    ]);
});

it('renders the named After content block area', function () {
    $edit = $this->twillRequest('GET', "posts/{$this->post->id}/edit", json: false);

    $edit->assertOk();
    expect((string) $edit->getContent())->toContain('"value":"after_content"');
});

it('persists an incomplete Accordion draft in After content', function () {
    ($this->saveIncompleteAccordion)()->assertOk();

    expect($this->post->blocks()->where('editor_name', 'after_content')->count())->toBe(2);
});

it('rejects an unlisted block without modifying the previous blocks', function () {
    ($this->saveIncompleteAccordion)()->assertOk();

    $this->twillRequest('PUT', "posts/{$this->post->id}", $this->fields + ['blocks' => [postsBlockPayload('text')]])
        ->assertStatus(422);

    expect($this->post->blocks()->count())->toBe(2);
});

it('accepts a Buttons Group in After content', function () {
    $this->twillRequest('PUT', "posts/{$this->post->id}", $this->fields + ['blocks' => [postsBlockPayload('buttons-group')]])
        ->assertOk();

    expect($this->post->blocks()->pluck('type')->all())->toBe(['buttons-group']);
});

it('does not publish a Post with an incomplete Accordion', function () {
    ($this->saveIncompleteAccordion)()->assertOk();

    $this->twillRequest('PUT', 'posts/publish', ['id' => $this->post->id, 'active' => false]);

    expect($this->post->fresh()->published)->toBeFalsy();
});

it('saves a Post when one of the allowed after-content blocks is not registered', function () {
    $registry = TwillBlocks::getFacadeRoot();
    $partial = Mockery::mock($registry)->makePartial();
    $partial->shouldReceive('findByName')->andReturnUsing(
        fn (string $name) => $name === 'grid' ? null : $registry->findByName($name),
    );
    TwillBlocks::swap($partial);

    $image = postsBlockPayload('image');

    $post = app(PostRepository::class)->create([
        'title' => ['en' => 'With an image block'],
        'languages' => [['value' => 'en', 'published' => true]],
        'blocks' => [$image],
    ]);

    expect($post->blocks()->count())->toBe(1);
});

it('never lists the Post itself in its own Posts Archive', function (bool $nested, bool $preview) {
    $category = postsArchiveCategory('News');
    $other = postsArchivePost('Other', categories: [$category]);
    $owner = postsArchivePost('Owner', categories: [$category]);
    $editor = Post::AFTER_CONTENT_EDITOR;
    $archives = [
        postsArchiveBlock(posts: [$owner, $other], editor: $editor),
        postsArchiveBlock(['posts_archive_source' => 'category'], category: $category, editor: $editor),
    ];
    $blocks = $nested ? [submittedBlock('group', blocks: ['group_items' => $archives], editor: $editor)] : $archives;

    if ($preview) {
        $html = (string) $this->twillRequest('PUT', "posts/preview/{$owner->id}", postsArchiveFields($blocks, published: true))->assertOk()->getContent();
    } else {
        app(PostRepository::class)->update($owner->id, postsArchiveFields($blocks, published: true));
        $html = BlockRenderer::fromEditor(Post::query()->findOrFail($owner->id), $editor)->render();
    }

    expect(postsArchiveTitles($html))->toBe(['Other', 'Other']);
})->with(['top level' => false, 'nested' => true])->with(['public' => false, 'preview' => true]);
