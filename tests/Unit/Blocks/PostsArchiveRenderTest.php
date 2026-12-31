<?php

use Etdv\Wcms\Twill\Components\Support\PostsArchiveData;

/**
 * @param  array<string, mixed>  $values
 * @param  list<array<string, mixed>>|null  $posts
 */
function blocksPostsArchiveRender(array $values = [], ?array $posts = null): string
{
    return view('twill-wcms::site.blocks.posts-archive', PostsArchiveData::prepare($values, $posts ?? [blocksPostsArchivePost()]))->render();
}

/**
 * @param  array<string, mixed>  $values
 * @return array<string, mixed>
 */
function blocksPostsArchivePost(array $values = []): array
{
    return $values + [
        'url' => '/blog/hello',
        'title' => 'Hello <world>',
        'excerpt' => 'A & B',
        'date' => '2026-03-05 10:00:00',
        'image' => '/img/cover.jpg',
        'imageAlt' => 'A cover',
    ];
}

it('renders the title, then the description, then the Posts', function () {
    $html = blocksPostsArchiveRender(['title' => '<News> & more', 'description' => '<p>From <strong>us</strong></p>']);
    $offsets = array_map(fn (string $needle): int|false => strpos($html, $needle), ['&lt;News&gt; &amp; more</h2>', '<p>From <strong>us</strong></p>', '<ul']);
    $sorted = $offsets;
    sort($sorted);

    expect($offsets)->not->toContain(false)->toBe($sorted);
});

it('renders no element for a blank title or description', function () {
    $xpath = htmlXPath(blocksPostsArchiveRender(['title' => '  ', 'description' => '<p></p>']));

    expect($xpath->query('/body/div/*')->length)->toBe(1)
        ->and($xpath->query('/body/div/ul')->length)->toBe(1);
});

it('renders a complete card', function () {
    $xpath = htmlXPath(blocksPostsArchiveRender());
    $image = domElement($xpath->query('//article/img')->item(0));

    expect($image?->getAttribute('src'))->toBe('/img/cover.jpg')
        ->and($image?->getAttribute('alt'))->toBe('A cover')
        ->and(trim($xpath->query('//article//time')->item(0)->textContent ?? ''))->toBe('5 March 2026')
        ->and($xpath->query('//article//h2/a')->item(0)?->textContent)->toBe('Hello <world>')
        ->and($xpath->query('//article//p')->item(0)?->textContent)->toBe('A & B');
});

it('renders a minimal card without empty elements', function () {
    $xpath = htmlXPath(blocksPostsArchiveRender([], [blocksPostsArchivePost(['image' => null, 'excerpt' => ' '])]));

    expect($xpath->query('//img | //p')->length)->toBe(0)
        ->and($xpath->query('//time')->length)->toBe(1)
        ->and($xpath->query('//h2/a')->length)->toBe(1);
});

it('makes the title the only link and stretches it over the card', function () {
    $xpath = htmlXPath(blocksPostsArchiveRender([], [blocksPostsArchivePost(), blocksPostsArchivePost(['url' => '/blog/second'])]));
    $links = $xpath->query('//article//a');

    expect($links->length)->toBe(2)
        ->and($xpath->query('//button')->length)->toBe(0)
        ->and(domElement($links->item(1))?->getAttribute('href'))->toBe('/blog/second')
        ->and(domElement($links->item(0))?->getAttribute('class'))->toContain('after:absolute after:inset-0')
        ->and(domElement($xpath->query('//article')->item(0))?->getAttribute('class'))->toContain('relative', 'focus-within:outline-2');
});

it('places card titles one level below the block title', function (array $values, string $heading) {
    expect(htmlXPath(blocksPostsArchiveRender($values))->query("//article//$heading/a")->length)->toBe(1);
})->with([
    'with a title' => [['title' => 'News'], 'h3'],
    'without a title' => [[], 'h2'],
]);

it('renders safe wrapper settings', function () {
    $wrapper = fn (array $values): ?DOMElement => domElement(htmlXPath(blocksPostsArchiveRender($values))->query('/body/div')->item(0));
    $valid = $wrapper(['anchor' => 'news', 'classes' => 'featured', 'padding' => ['top' => 'pt-4'], 'margin' => ['left' => 'ml-12']]);
    $invalid = $wrapper(['anchor' => 'bad anchor', 'classes' => 'ok "><script> also-ok']);

    expect($valid?->getAttribute('id'))->toBe('news')
        ->and($valid?->getAttribute('class'))->toBe('wcms-block twill-block-posts-archive pt-4 pr-0 pb-0 pl-0 mx-auto ml-12 featured')
        ->and($invalid?->hasAttribute('id'))->toBeFalse()
        ->and($invalid?->getAttribute('class'))->toEndWith('mx-auto ok also-ok');
});

it('lays out the cards', function (mixed $layout, string $columns) {
    $list = domElement(htmlXPath(blocksPostsArchiveRender(['layout' => $layout]))->query('//ul')->item(0));

    expect($list?->getAttribute('class'))->toBe('grid list-none gap-6 p-0 '.$columns);
})->with([
    'grid' => ['grid', 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'],
    'vertical' => ['vertical', 'grid-cols-1'],
    'missing' => [null, 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'],
    'unsupported' => ['carousel', 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'],
]);

it('renders nothing without Posts', function () {
    expect(trim(blocksPostsArchiveRender(['title' => 'News', 'description' => '<p>Text</p>'], [])))->toBe('');
});

it('falls back to selected Posts for an unknown source', function (mixed $source) {
    expect(PostsArchiveData::source($source))->toBe('selected');
})->with([[null], ['tag'], [['category']]]);
