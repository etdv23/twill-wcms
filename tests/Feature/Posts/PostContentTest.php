<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTranslation;

/**
 * Serializes HTML through DOMDocument so equivalent markup (`attr=""` and `attr`, `<img>` and `<img />`) compares equal.
 */
function postsContentDom(?string $html): string
{
    $document = htmlXPath($html)->document;

    return str_replace('=""', '', $document->saveHTML($document->getElementsByTagName('body')->item(0)));
}

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    config(['translatable.locales' => ['en', 'vi']]);
    $this->languages = [['value' => 'en', 'published' => true], ['value' => 'vi', 'published' => true]];
    $this->twillRequest('POST', 'posts', ['languages' => $this->languages])->assertOk();
    $this->post = Post::query()->latest('id')->firstOrFail();
    $this->image = '<p>Text</p><div data-wcms-image=""><img src="/example.jpg" alt="Example"></div>';
});

it('renders the top-level enhanced editor', function () {
    $edit = $this->twillRequest('GET', "posts/{$this->post->id}/edit", json: false);

    $edit->assertOk();
    expect((string) $edit->getContent())->toContain('saveEditsImmediately: true');
});

it('round-trips localized HTML with an image', function () {
    $this->twillRequest('PUT', "posts/{$this->post->id}", [
        'content' => ['en' => $this->image, 'vi' => '<p>Tiếng Việt</p>'],
        'languages' => $this->languages,
    ])->assertOk();
    $this->post->refresh();

    expect(postsContentDom($this->post->translate('en', false)?->content))->toBe(postsContentDom($this->image))
        ->and($this->post->translate('vi', false)?->content)->toBe('<p>Tiếng Việt</p>');
});

it('clears the optional content', function () {
    $this->twillRequest('PUT', "posts/{$this->post->id}", [
        'content' => ['en' => $this->image, 'vi' => '<p>Tiếng Việt</p>'],
        'languages' => $this->languages,
    ])->assertOk();

    $this->twillRequest('PUT', "posts/{$this->post->id}", ['content' => ['en' => ''], 'languages' => $this->languages])->assertOk();

    expect(blank($this->post->fresh()->translate('en', false)?->content))->toBeTrue();
});

it('keeps every kind of formatting the editor produces', function () {
    $editorOutput = implode('', [
        '<h2>Heading</h2><h3 style="text-align: center">Centered</h3>',
        '<p style="text-align: right"><strong>Bold</strong> <em>italic</em> <u>underline</u> <s>strike</s></p>',
        '<ul><li><p>Bullet</p></li></ul><ol><li><p>Number</p></li></ol>',
        '<blockquote><p>Quote</p></blockquote><hr>',
        '<p><a target="_blank" rel="noopener noreferrer nofollow" href="https://example.com">External</a> ',
        '<a href="#twillInternalLink::Etdv\\Wcms\\Twill\\Capsules\\Posts\\Models\\Post#5">Internal</a> ',
        '<a href="mailto:editor@example.com">Mail</a> <a href="/about">Relative</a></p>',
        '<div data-wcms-image="" class="wcms-inline-image" style="text-align: center;">',
        '<img src="https://cdn.example.com/a.jpg" alt="Alt" style="max-width: 100%; height: 180px; width: 320px;display: inline-block;"></div>',
    ]);

    $this->twillRequest('PUT', "posts/{$this->post->id}", ['content' => ['en' => $editorOutput], 'languages' => $this->languages])->assertOk();

    expect(postsContentDom($this->post->fresh()->translate('en', false)?->content))->toBe(postsContentDom($editorOutput));
});

it('round-trips an aligned YouTube iframe embed', function () {
    $embed = '<div data-wcms-iframe="" style="text-align: center"><iframe src="https://www.youtube.com/embed/testVideo01?controls=0&amp;rel=0" title="Video" width="560" height="315" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen="" style="max-width: 100%; border: 0; display: inline-block;" sandbox="allow-scripts allow-presentation allow-same-origin"></iframe></div>';
    $content = '<p>Before</p>'.$embed.'<p>After</p>';

    $this->twillRequest('PUT', "posts/{$this->post->id}", ['content' => ['en' => $content], 'languages' => $this->languages])->assertOk();

    expect(postsContentDom($this->post->fresh()->translate('en', false)?->content))->toBe(postsContentDom($content));
});

it('removes script content while keeping the text', function () {
    $this->twillRequest('PUT', "posts/{$this->post->id}", ['content' => ['en' => implode('', [
        '<p>Safe text<script>alert(1)</script></p>',
        '<img src="/x.jpg" alt="x" onerror="alert(2)" style="background:url(javascript:alert(3)); width: 20px">',
        '<p><a href="javascript:alert(4)">Click</a> <a href=" JaVaScRiPt:alert(5)">Again</a></p>',
        '<iframe src="java&#x09;script:alert(7)" title=\'Injected src="fake"\' onload="alert(8)"></iframe>',
        '<iframe src="data:text/html,alert(9)"></iframe><iframe src="//evil.example/embed"></iframe>',
        '<iframe src="/embed/123"></iframe><iframe src="https://user:secret@evil.example/embed"></iframe>',
        '<iframe srcdoc="&lt;script&gt;alert(10)&lt;/script&gt;"></iframe>',
        '<iframe src="https://www.youtube.com.example/embed/testVideo01" width="invalid" height="315" loading="eager" sandbox="allow-same-origin" allow="camera" srcdoc="injected" onload="alert(11)" style="position: fixed"></iframe>',
        '<p onclick="alert(6)" style="position: fixed">Kept</p>',
    ])], 'languages' => $this->languages])->assertOk();

    $stored = (string) $this->post->fresh()->translate('en', false)?->content;

    expect($stored)->toContain('Safe text', 'Click', 'Again', 'Kept', 'style="width: 20px;"')
        ->not->toContain('<script')
        ->not->toContain('alert')
        ->not->toContain('onerror')
        ->not->toContain('onclick')
        ->not->toContain('javascript')
        ->not->toContain('onload')
        ->not->toContain('Injected', 'loading="eager"', 'allow="camera"', 'position', 'allow-same-origin', 'srcdoc', 'width="invalid"')
        ->and(htmlXPath($stored)->query('//iframe')->length)->toBe(1)
        ->and($stored)->toContain('src="https://www.youtube.com.example/embed/testVideo01"', 'height="315"', 'sandbox="allow-scripts allow-presentation"');
});

it('sanitizes bodies in previews of unsaved changes and stored revisions', function () {
    $response = $this->twillRequest('PUT', "posts/preview/{$this->post->id}", [
        'content' => ['en' => '<p>Preview</p><script>alert(1)</script>'],
        'languages' => $this->languages,
        'activeLanguage' => 'en',
    ], json: false);

    $response->assertOk();
    expect((string) $response->getContent())->toContain('Preview')->not->toContain('alert(1)');
});

it('sanitizes bodies stored before sanitizing was introduced', function () {
    $unsafe = '<p>Legacy</p><script>alert(1)</script>';
    $safe = '<p>Already safe</p><hr><div data-wcms-image="" class="wcms-inline-image" style="text-align: center;"><img src="/a.jpg" alt="A" style="max-width: 100%; height: auto;"></div>';
    $translations = PostTranslation::query();
    (clone $translations)->where('post_id', $this->post->id)->where('locale', 'en')->update(['content' => $unsafe]);
    (clone $translations)->where('post_id', $this->post->id)->where('locale', 'vi')->update(['content' => $safe]);
    $content = fn (string $locale): ?string => (clone $translations)->where('post_id', $this->post->id)->where('locale', $locale)->value('content');

    $this->artisan('wcms:sanitize-post-content', ['--pretend' => true])
        ->expectsOutputToContain("Post {$this->post->id} [en] would change")
        ->doesntExpectOutputToContain('[vi]')
        ->assertSuccessful();
    expect($content('en'))->toBe($unsafe);

    $this->artisan('wcms:sanitize-post-content')->expectsOutputToContain('1 Post bodies sanitized.')->assertSuccessful();
    expect($content('en'))->toBe('<p>Legacy</p>')
        ->and($content('vi'))->toBe($safe);
});
