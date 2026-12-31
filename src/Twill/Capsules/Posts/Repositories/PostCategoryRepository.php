<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleNesting;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Services\PostCategoryTreeManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @extends ModuleRepository<PostCategory>
 */
class PostCategoryRepository extends ModuleRepository
{
    use HandleNesting, HandleSlugs, HandleTranslations;

    public function __construct(PostCategory $model, private readonly PostCategoryTreeManager $tree)
    {
        $this->model = $model;
    }

    public function create(array $fields): TwillModelContract
    {
        return DB::transaction(function () use ($fields): TwillModelContract {
            $this->tree->lockTree();
            $fields['parent_id'] = $this->tree->validateParent($fields['parent_id'] ?? null, null);

            return parent::create($fields);
        }, 3);
    }

    public function update(int|string $id, array $fields): TwillModelContract
    {
        return DB::transaction(function () use ($id, $fields): TwillModelContract {
            $this->tree->lockTree();
            if (array_key_exists('parent_id', $fields)) {
                $category = PostCategory::query()->findOrFail($id);
                $fields['parent_id'] = $this->tree->validateParent($fields['parent_id'], $category);
            }

            return parent::update($id, $fields);
        }, 3);
    }

    public function beforeSave(TwillModelContract $object, array $fields): void
    {
        foreach ($fields['slug'] ?? [] as $locale => $slug) {
            if (! in_array($locale, getLocales(), true) || ! is_string($slug) || $slug === '') {
                continue;
            }

            $conflict = PostCategory::query()
                ->whereKeyNot($object->getKey())
                ->whereHas('slugs', static fn ($query) => $query->where('locale', $locale)->where('slug', $slug)->where('active', true))
                ->exists();
            if ($conflict) {
                throw ValidationException::withMessages(["slug.$locale" => 'This slug is already used by another category.']);
            }
        }

        parent::beforeSave($object, $fields);
    }

    public function bulkRestore(array $ids): bool
    {
        return DB::transaction(function () use ($ids): bool {
            foreach ($ids as $id) {
                $this->restore($id);
            }

            return true;
        }, 3);
    }
}
