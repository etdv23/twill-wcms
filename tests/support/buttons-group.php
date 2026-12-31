<?php

use A17\Twill\Models\Block;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Illuminate\Database\Eloquent\Model;

require_once __DIR__.'/posts-archive.php';

/**
 * A complete submitted button linking to `/start`, unless the content says otherwise.
 *
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function buttonsGroupButton(array $content = [], ?Model $linked = null): array
{
    return submittedBlock(
        'button',
        $content + ['label' => ['en' => 'Start'], 'url' => ['en' => '/start']] + ($linked ? ['destination_type' => 'entity'] : []),
        browsers: $linked ? ['linkables' => [['id' => $linked->getKey(), 'endpointType' => $linked->getMorphClass()]]] : [],
        repeater: true,
    );
}

/**
 * @param  list<array<string, mixed>>  $buttons
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function buttonsGroupBlock(array $buttons = [], array $content = [], string $editor = 'default'): array
{
    return submittedBlock('buttons-group', $content, blocks: ['buttons_group_buttons' => $buttons], editor: $editor);
}

/**
 * @return list<Block>
 */
function buttonsGroupSavedButtons(Page|Post $owner): array
{
    return array_values(buttonsGroupSaved($owner)->children->whereInstanceOf(Block::class)->all());
}

function buttonsGroupSaved(Page|Post $owner): Block
{
    $block = $owner->newQuery()->findOrFail($owner->getKey())->blocks()->where('type', 'buttons-group')->with('children')->first();

    return $block instanceof Block ? $block : throw new RuntimeException('No Buttons Group was saved.');
}
