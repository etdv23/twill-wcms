<?php

use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->fields = [
        'title' => ['en' => 'Embed owner', 'vi' => 'Embed tiếng Việt'],
        'languages' => publishedLanguages('en', 'vi'),
    ];
});

dataset('embed block owners', [
    'Page' => ['pages', PageRepository::class, 'default'],
    'Post' => ['posts', PostRepository::class, Post::AFTER_CONTENT_EDITOR],
]);

it('round-trips translated frame data and independent wrapper settings', function () {
    $page = app(PageRepository::class)->create($this->fields);
    $embed = submittedBlock('embed', [
        'embed_code' => [
            'en' => '<iframe src="https://player.example/en" width="320" style="border: 1px"></iframe>',
            'vi' => '<iframe src="https://player.example/vi"></iframe>',
        ],
        'embed_alignment' => 'right',
        'embed_padding_top' => 'pt-4',
        'embed_margin_left' => 'ml-2',
        'embed_anchor' => 'clip',
        'embed_html_classes' => 'feature',
    ]);

    $this->twillRequest('PUT', "pages/{$page->getKey()}", $this->fields + ['blocks' => [$embed]])->assertOk();

    $page->refresh();
    $stored = $page->blocks()->where('type', 'embed')->firstOrFail();
    $code = $stored->content['embed_code']['en'];
    $edit = $this->twillRequest('GET', "pages/{$page->getKey()}/edit", json: false)->assertOk();
    $xpath = htmlXPath($page->renderBlocks());
    $wrapper = domElement($xpath->query("//*[@id='clip']")->item(0));
    $frame = domElement($xpath->query("//*[@id='clip']/div/iframe")->item(0));

    expect($code)->toContain('width="320"')->not->toContain('style=')
        ->and((string) $edit->getContent())->toContain("blocks[{$stored->getKey()}][embed_code]", 'player.example')
        ->and($wrapper?->getAttribute('class'))->toContain('pt-4', 'ml-2', 'feature')
        ->and(domElement($frame?->parentNode)?->getAttribute('style'))->toBe('text-align: right')
        ->and($frame?->getAttribute('src'))->toBe('https://player.example/en');

    app()->setLocale('vi');
    expect($page->renderBlocks())->toContain('https://player.example/vi')->not->toContain('player.example/en');
});

it('rejects a nested invalid embed before a block or revision is written', function (string $module, string $repository, string $editor) {
    $item = app($repository)->create($this->fields);
    $revisionCount = $item->revisions()->count();
    $embed = submittedBlock('embed', ['embed_code' => ['en' => '', 'vi' => '<iframe src="/video"></iframe>']]);
    $group = submittedBlock('group', blocks: ['group_items' => [$embed]], editor: $editor);

    $response = $this->twillRequest('PUT', "$module/{$item->getKey()}", $this->fields + ['blocks' => [$group]])->assertUnprocessable();

    expect($response->json())->toHaveKey("blocks.{$embed['id']}[embed_code][vi]")
        ->and($item->blocks()->count())->toBe(0)
        ->and($item->revisions()->count())->toBe($revisionCount);
})->with('embed block owners');

it('applies the embed policy before saving a draft revision', function (string $module, string $repository, string $editor) {
    $item = app($repository)->create($this->fields);
    $revisionCount = $item->revisions()->count();
    $block = submittedBlock(
        'embed',
        ['embed_code' => ['en' => '<iframe src="/relative-player"></iframe>']],
        editor: $editor,
    );
    $fields = $this->fields + ['cmsSaveType' => 'draft-revision'];

    $this->twillRequest('PUT', "$module/{$item->getKey()}", $fields + ['blocks' => [$block]])->assertUnprocessable();
    expect($item->revisions()->count())->toBe($revisionCount);

    $block['content']['embed_code']['en'] = '<iframe src="https://player.example/video" style="width: 500px"></iframe>';
    $text = submittedBlock('text', ['richtext_text' => ['en' => '<p>Text</p><iframe src="/relative-player"></iframe>']]);
    $duplicate = $block;
    $duplicate['content']['embed_code']['en'] = '<iframe src="/stale-copy"></iframe>';
    $group = submittedBlock(
        'group',
        blocks: ['group_items' => [$block, $text], 'duplicate|group_items' => [$duplicate]],
        editor: $editor,
    );
    $this->twillRequest('PUT', "$module/{$item->getKey()}", $fields + ['blocks' => [$group]])->assertOk();
    $revision = $item->revisions()->reorder('id', 'desc')->firstOrFail();
    $payload = json_decode($revision->getAttribute('payload'), true, flags: JSON_THROW_ON_ERROR);
    $children = $payload['blocks'][0]['blocks'];
    expect($children['group_items'][0]['content']['embed_code']['en'])->not->toContain('style=')
        ->and($children['group_items'][1]['content']['richtext_text']['en'])->toBe('<p>Text</p>')
        ->and($children)->not->toHaveKey('duplicate|group_items')
        ->and($item->blocks()->count())->toBe(0)
        ->and($item->revisions()->count())->toBe($revisionCount + 1);
})->with('embed block owners');

it('keeps the sandbox and child document intact in Twill’s single-block preview', function () {
    $source = 'https://widget.example/embed.js';
    config(['twill-wcms.embed.script_providers' => [$source => []]]);
    $block = submittedBlock('embed', ['embed_code' => ['en' => '<script src="'.$source.'"></script>']]);

    $response = $this->twillRequest('POST', 'blocks/preview', $block + ['activeLanguage' => 'en'], json: false)->assertOk();
    $frame = domElement(htmlXPath((string) $response->getContent())->query('//iframe')->item(0));

    expect($frame?->getAttribute('sandbox'))->toBe('allow-scripts')
        ->and($frame?->getAttribute('srcdoc'))->toContain('<meta charset="utf-8">', $source);
});

it('sanitizes nested rich-text iframes in Twill’s single-block preview', function () {
    $text = submittedBlock('text', ['richtext_text' => [
        'en' => '<p>Preview &lt;placeholder&gt;</p><iframe src="/relative-player"></iframe><iframe src="https://player.example/video"></iframe>',
    ]]);
    $group = submittedBlock('group', blocks: ['group_items' => [$text]]);
    $response = $this->twillRequest('POST', 'blocks/preview', $group + ['activeLanguage' => 'en'], json: false)->assertOk();
    $xpath = htmlXPath((string) $response->getContent());
    $frames = $xpath->query('//iframe');

    expect($frames->length)->toBe(1)
        ->and(domElement($frames->item(0))?->getAttribute('sandbox'))->toBe('allow-scripts allow-presentation')
        ->and($xpath->query('//p')->item(0)?->textContent)->toBe('Preview <placeholder>');
});

it('keeps approved scripts isolated and stops rendering them from content and revisions when revoked', function () {
    $source = 'https://widget.example/embed.js';
    config(['twill-wcms.embed.script_providers' => [$source => ['title' => 'Approved widget']]]);
    $fields = $this->fields + [
        'blocks' => [submittedBlock(
            'embed',
            ['embed_code' => ['en' => '<script src="'.$source.'"></script>']],
            editor: Post::AFTER_CONTENT_EDITOR,
        )],
    ];
    $repository = app(PostRepository::class);
    $post = $repository->create($fields);
    $revision = $post->revisions()->firstOrFail();
    $render = fn ($item): string => $item->renderNamedBlocks(Post::AFTER_CONTENT_EDITOR);
    $public = $render($post);
    $frame = domElement(htmlXPath($public)->query('//iframe')->item(0));

    expect($frame?->getAttribute('sandbox'))->toBe('allow-scripts')
        ->and($frame?->getAttribute('srcdoc'))->toContain($source)
        ->and($public)->not->toContain('<script')
        ->and($render($repository->preview($post->getKey(), $fields)))->toBe($public)
        ->and(json_decode($revision->getAttribute('payload'), true, flags: JSON_THROW_ON_ERROR)['blocks'][0]['content']['embed_code']['en'])
        ->toBe('<script src="'.$source.'" defer=""></script>');

    config(['twill-wcms.embed.script_providers' => []]);
    expect($render($post))->not->toContain('<iframe')
        ->and($render($repository->previewForRevision($post->getKey(), $revision->getKey())))->not->toContain('<iframe');
});
