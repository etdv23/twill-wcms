<?php

use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;

beforeEach(function () {
    $this->language = ['languages' => [['value' => 'en', 'published' => true]]];
    $this->posts = app(PostRepository::class);
    $categories = app(PostCategoryRepository::class);
    $this->parent = $categories->create(['title' => ['en' => 'Parent']] + $this->language);
    $this->child = $categories->create(['parent_id' => $this->parent->id, 'title' => ['en' => 'Child']] + $this->language);
    $this->post = $this->posts->create(['browsers' => ['categories' => [['id' => $this->child->id], ['id' => $this->parent->id]]]] + $this->language);
});

it('keeps unpublished categories in browser order with their path labels', function () {
    $selected = $this->posts->getFormFields($this->post->fresh())['browsers']['categories'];

    expect(array_column($selected, 'id'))->toBe([$this->child->id, $this->parent->id])
        ->and($selected[0]['name'])->toBe('Parent / Child')
        ->and($this->post->fresh()->mainCategory()?->id)->toBe($this->child->id);
});

it('updates the main category when the categories are reordered', function () {
    $post = $this->posts->update($this->post->id, ['browsers' => ['categories' => [['id' => $this->parent->id], ['id' => $this->child->id]]]] + $this->language);

    expect($post->mainCategory()?->id)->toBe($this->parent->id)
        ->and($post->categories->modelKeys())->toBe([$this->parent->id, $this->child->id]);
});
