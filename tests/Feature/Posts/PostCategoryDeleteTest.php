<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->categories = app(PostCategoryRepository::class);
    $this->createCategory = fn (?PostCategory $parent = null): PostCategory => $this->categories->create(['parent_id' => $parent?->id]);
});

it('promotes the children of a deleted root in order and keeps post assignments', function () {
    $parent = ($this->createCategory)();
    $first = ($this->createCategory)($parent);
    $second = ($this->createCategory)($parent);
    $grandchild = ($this->createCategory)($first);
    $post = DB::table('posts')->insertGetId(['published' => true]);
    DB::table('post_post_category')->insert([
        ['post_id' => $post, 'post_category_id' => $parent->id, 'position' => 1],
        ['post_id' => $post, 'post_category_id' => $first->id, 'position' => 2],
    ]);

    $this->categories->delete($parent->id);

    expect($first->fresh()->parent_id)->toBeNull()
        ->and($second->fresh()->parent_id)->toBeNull()
        ->and($grandchild->fresh()->parent_id)->toBe($first->id)
        ->and($first->fresh()->position)->toBeLessThan($second->fresh()->position)
        ->and(DB::table('post_post_category')->where('post_id', $post)->pluck('post_category_id')->all())->toBe([$first->id])
        ->and(DB::table('posts')->where('id', $post)->where('published', true)->exists())->toBeTrue();

    $this->categories->restore($parent->id);

    expect($parent->fresh()->parent_id)->toBeNull()
        ->and(DB::table('post_post_category')->where('post_category_id', $parent->id)->exists())->toBeFalse();
});

it('keeps the promoted child after deleting and purging its parent', function () {
    $parent = ($this->createCategory)();
    $child = ($this->createCategory)($parent);
    $leaf = ($this->createCategory)($child);

    $this->categories->delete($child->id);
    $this->categories->forceDelete($child->id);

    expect($leaf->fresh()->parent_id)->toBe($parent->id)
        ->and(PostCategory::withTrashed()->find($child->id))->toBeNull();
});

it('bulk restores a category whose former parent moved as a valid root', function () {
    $leaf = ($this->createCategory)(($this->createCategory)());
    $formerParent = ($this->createCategory)();
    $trashed = ($this->createCategory)($formerParent);

    $this->categories->delete($trashed->id);
    $this->categories->update($formerParent->id, ['parent_id' => $leaf->id]);
    $this->categories->bulkRestore([$trashed->id]);

    expect($trashed->fresh()->parent_id)->toBeNull()
        ->and($trashed->fresh()->trashed())->toBeFalse()
        ->and(PostCategory::query()->isBroken())->toBeFalse();
});
