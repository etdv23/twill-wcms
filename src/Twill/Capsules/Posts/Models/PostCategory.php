<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Models;

use A17\Twill\Models\Behaviors\HasNesting;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Behaviors\Sortable;
use A17\Twill\Models\Model;
use Etdv\Wcms\Twill\Capsules\Posts\Services\PostCategoryTreeManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * @property string|null $title
 * @property string|null $description
 * @property-read Collection<int, PostCategoryTranslation> $translations
 */
class PostCategory extends Model implements Sortable
{
    use HasNesting, HasPosition, HasSlug, HasTranslation;

    protected $fillable = ['published', 'parent_id', 'position', 'title', 'description'];

    public $translatedAttributes = ['title', 'description'];

    public $slugAttributes = ['title'];

    public function getTitleInBrowserAttribute(): string
    {
        return $this->ancestors->sortBy('_lft')->push($this)->map(
            static fn (PostCategory $category): string => $category->title ?: ($category->translate(config('app.fallback_locale'), false)?->title ?: (string) $category->getKey()),
        )->implode(' / ');
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            app(PostCategoryTreeManager::class)->lockTree();
            if (! $this->exists) {
                return null;
            }

            $this->refresh();
            $parentId = $this->parent_id;
            $position = (int) static::query()->where('parent_id', $parentId)->max('position');

            foreach ($this->children()->withTrashed()->orderBy('position')->orderBy('id')->get() as $child) {
                $child->refresh();
                $child->parent_id = $parentId;
                $child->position = ++$position;
                if (! $child->save()) {
                    throw new RuntimeException('Could not promote a child category.');
                }
            }

            if (! parent::delete()) {
                throw new RuntimeException('Could not delete the category.');
            }

            DB::table('post_post_category')->where('post_category_id', $this->getKey())->delete();

            return true;
        }, 3);
    }

    public function restore(): bool
    {
        return DB::transaction(function (): bool {
            app(PostCategoryTreeManager::class)->lockTree();
            $this->refresh();
            if (! $this->trashed()) {
                return false;
            }

            $this->makeRoot();
            $this->position = (int) static::query()->whereNull('parent_id')->max('position') + 1;

            return parent::restore();
        }, 3);
    }
}
