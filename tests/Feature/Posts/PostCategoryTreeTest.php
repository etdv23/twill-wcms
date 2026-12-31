<?php

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Illuminate\Validation\ValidationException;

/**
 * @param  list<array{id: int, children: list<mixed>}>  $children
 * @return array{id: int, children: list<mixed>}
 */
function postsCategoryNode(PostCategory $category, array $children = []): array
{
    return ['id' => $category->id, 'children' => $children];
}

/**
 * Completes a reorder payload with every other active category appended as a root,
 * because a reorder must list each active category exactly once.
 *
 * @param  list<array{id: int, children: list<mixed>}>  $tree
 * @return list<array{id: int, children: list<mixed>}>
 */
function postsCompleteCategoryTree(array $tree): array
{
    $listed = [];
    $collect = function (array $nodes) use (&$collect, &$listed): void {
        foreach ($nodes as $node) {
            $listed[] = $node['id'];
            $collect($node['children']);
        }
    };
    $collect($tree);

    return [
        ...$tree,
        ...PostCategory::query()->whereKeyNot($listed)->orderBy('id')->pluck('id')
            ->map(fn (int $id): array => ['id' => $id, 'children' => []])
            ->all(),
    ];
}

function postsExpectParentError(Closure $operation): void
{
    try {
        $operation();
    } catch (ValidationException $error) {
        expect($error->errors())->toHaveKey('parent_id');

        return;
    }

    test()->fail('The invalid parent was accepted.');
}

beforeEach(function () {
    $this->actingAsTwillSuperadmin();
    $categories = app(PostCategoryRepository::class);
    $this->categories = $categories;
    $this->createCategory = fn (string $title, ?PostCategory $parent = null): PostCategory => $categories->create([
        'title' => ['en' => $title],
        'languages' => [['value' => 'en', 'published' => true]],
        'parent_id' => $parent?->id,
    ]);
    $this->createTree = function (): void {
        $this->root = ($this->createCategory)('Root');
        $this->child = ($this->createCategory)('Child', $this->root);
        $this->grandchild = ($this->createCategory)('Grandchild', $this->child);
        $this->otherRoot = ($this->createCategory)('Other root');
        $this->otherChild = ($this->createCategory)('Other child', $this->otherRoot);
    };
    $this->assertValidReorder = function (): void {
        $valid = postsCompleteCategoryTree([
            postsCategoryNode($this->otherRoot),
            postsCategoryNode($this->root, [postsCategoryNode($this->otherChild), postsCategoryNode($this->child, [postsCategoryNode($this->grandchild)])]),
        ]);

        $this->twillRequest('POST', 'postCategories/reorder', ['ids' => $valid])->assertOk();

        expect($this->root->children()->orderBy('position')->pluck('id')->all())->toBe([$this->otherChild->id, $this->child->id])
            ->and($this->grandchild->fresh()->parent_id)->toBe($this->child->id)
            ->and($this->otherRoot->fresh()->parent_id)->toBeNull();
    };
});

it('saves three category levels', function () {
    ($this->createTree)();

    expect($this->grandchild->ancestors()->count())->toBe(2);
});

it('rejects parents that would exceed three levels or create a cycle', function () {
    ($this->createTree)();

    postsExpectParentError(fn () => ($this->createCategory)('Invalid leaf', $this->grandchild));
    postsExpectParentError(fn () => $this->categories->update($this->otherRoot->id, ['parent_id' => $this->child->id]));
    postsExpectParentError(fn () => $this->categories->update($this->root->id, ['parent_id' => $this->grandchild->id]));
});

it('rejects an invalid reorder atomically', function () {
    ($this->createTree)();
    $snapshot = static fn (): array => PostCategory::query()->orderBy('id')
        ->get(['id', 'position', 'parent_id', '_lft', '_rgt'])->toArray();
    $before = $snapshot();
    $invalid = postsCompleteCategoryTree([
        postsCategoryNode($this->root, [postsCategoryNode($this->child, [postsCategoryNode($this->grandchild, [postsCategoryNode($this->otherChild)])])]),
        postsCategoryNode($this->otherRoot),
    ]);

    $this->twillRequest('POST', 'postCategories/reorder', ['ids' => $invalid])->assertStatus(422);

    expect($snapshot())->toBe($before);
});

it('persists sibling order and parent changes from a valid reorder', function () {
    ($this->createTree)();

    ($this->assertValidReorder)();
});

it('accepts a valid reorder when unrelated categories already exist', function () {
    $unrelated = [($this->createCategory)('Unrelated one'), ($this->createCategory)('Unrelated two')];
    ($this->createTree)();

    ($this->assertValidReorder)();

    foreach ($unrelated as $category) {
        expect($category->fresh()->parent_id)->toBeNull();
    }
});

it('rejects a reorder that omits an existing category', function () {
    ($this->createCategory)('Unrelated');
    ($this->createTree)();
    $partial = [
        postsCategoryNode($this->otherRoot),
        postsCategoryNode($this->root, [postsCategoryNode($this->otherChild), postsCategoryNode($this->child, [postsCategoryNode($this->grandchild)])]),
    ];

    $this->twillRequest('POST', 'postCategories/reorder', ['ids' => $partial])->assertStatus(422);
});
