<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;

function blocksGalleryPersistenceSaved(Page $page): Block
{
    $block = $page->fresh()->blocks->firstWhere('type', 'gallery');

    return $block instanceof Block ? $block : throw new RuntimeException('The page has no saved gallery.');
}

/**
 * @return list<string>
 */
function blocksGalleryPersistenceAlts(Page $page): array
{
    preg_match_all('/<img\b[^>]*\balt="([^"]*)"/', $page->fresh()->renderBlocks(), $alts);

    return $alts[1];
}

/**
 * @return list<int>
 */
function blocksGalleryPersistenceMediaIds(Block $block): array
{
    return $block->medias
        ->filter(fn ($media) => $media->getRelation('pivot')->role === 'gallery_images' && $media->getRelation('pivot')->crop === 'default')
        ->pluck('id')
        ->values()
        ->all();
}

beforeEach(function () {
    config(['translatable.locales' => ['en', 'fr']]);

    $this->repository = app(PageRepository::class);
    $this->images = [
        siteSettingsMedia(alt: 'First')[0],
        siteSettingsMedia(alt: 'Second')[0],
        siteSettingsMedia(alt: 'Third')[0],
    ];
    $this->content = [
        'gallery_title' => ['en' => 'Our team', 'fr' => 'Notre équipe'],
        'gallery_description' => ['en' => '<p>Meet <strong>us</strong></p>', 'fr' => '<p>Rencontrez-<strong>nous</strong></p>'],
        'gallery_presentation' => 'carousel',
        'gallery_show_controls' => true,
        'gallery_show_indicators' => false,
        'gallery_padding_top' => 'pt-4',
        'gallery_padding_right' => 'pr-2',
        'gallery_padding_bottom' => 'pb-6',
        'gallery_padding_left' => 'pl-8',
        'gallery_margin_top' => 'mt-2',
        'gallery_margin_right' => 'mr-4',
        'gallery_margin_bottom' => 'mb-8',
        'gallery_margin_left' => 'ml-12',
        'gallery_anchor' => 'photos',
        'gallery_html_classes' => 'team gallery-wide',
    ];
    $this->data = [
        'published' => false,
        'title' => ['en' => 'Gallery', 'fr' => 'Galerie'],
        'languages' => publishedLanguages('en', 'fr'),
        'blocks' => [submittedBlock('gallery', $this->content, medias: ['gallery_images' => $this->images])],
    ];
    $this->page = $this->repository->create($this->data);
});

it('keeps every shared setting after reload', function () {
    expect(blocksGalleryPersistenceSaved($this->page)->content)->toEqual($this->content);
});

it('keeps a title and description per locale and the same images in every locale', function () {
    $block = blocksGalleryPersistenceSaved($this->page);

    $ids = array_column($this->images, 'id');

    app()->setLocale('en');
    $english = [$block->translatedInput('gallery_title'), $block->translatedInput('gallery_description'), blocksGalleryPersistenceMediaIds($block), blocksGalleryPersistenceAlts($this->page)];
    app()->setLocale('fr');
    $french = [$block->translatedInput('gallery_title'), $block->translatedInput('gallery_description'), blocksGalleryPersistenceMediaIds($block), blocksGalleryPersistenceAlts($this->page)];

    expect($english)->toBe(['Our team', '<p>Meet <strong>us</strong></p>', $ids, ['First', 'Second', 'Third']])
        ->and($french)->toBe(['Notre équipe', '<p>Rencontrez-<strong>nous</strong></p>', $ids, ['First', 'Second', 'Third']]);
});

it('keeps a new image order after saving', function () {
    $data = $this->data;
    $data['blocks'][0]['medias']['gallery_images'] = [$this->images[2], $this->images[0], $this->images[1]];
    $this->repository->update($this->page->id, $data);

    expect(blocksGalleryPersistenceMediaIds(blocksGalleryPersistenceSaved($this->page)))
        ->toBe([$this->images[2]['id'], $this->images[0]['id'], $this->images[1]['id']])
        ->and(blocksGalleryPersistenceAlts($this->page))->toBe(['Third', 'First', 'Second']);
});

it('renders the saved settings on the wrapper', function () {
    app()->setLocale('fr');
    $html = $this->page->fresh()->renderBlocks();

    expect($html)->toContain(
        'id="photos"',
        'wcms-block twill-block-gallery pt-4 pr-2 pb-6 pl-8 mt-2 mr-4 mb-8 ml-12 team gallery-wide',
        'Notre équipe',
        'Rencontrez-<strong>nous</strong>',
        'data-twe-carousel-init',
        'data-twe-slide="next"',
    )->not->toContain('data-twe-carousel-indicators');
});
