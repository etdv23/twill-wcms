<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Services\Listings\Filters\BasicFilter;
use A17\Twill\Services\Listings\Filters\TableFilters;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostPublicationValidation;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostUrl;
use Etdv\Wcms\Twill\Controllers\Behaviours\ValidatesPublication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PostController extends ModuleController
{
    /** @use ValidatesPublication<Post> */
    use ValidatesPublication;

    protected $moduleName = 'posts';

    protected $viewPrefix = 'twill-wcms::admin.posts';

    protected $previewView = 'twill-wcms::site.post';

    protected $defaultOrders = ['publish_start_date' => 'desc', 'id' => 'desc'];

    protected function setUpController(): void
    {
        $this->enableFeature();
        $this->enableBulkFeature();
        $this->setPermalinkBase(PostUrl::prefix());
        $this->withoutLanguageInPermalink();
    }

    protected function formData($request): array
    {
        return [
            'postCategoryBrowserSize' => max(2, PostCategory::query()->count()),
            'postTagOptions' => $this->postTagOptions(),
        ];
    }

    public function filters(): TableFilters
    {
        if ($this->request->route()?->getActionMethod() !== 'index') {
            return parent::filters();
        }

        return once(fn (): TableFilters => TableFilters::make([
            BasicFilter::make()
                ->queryString('category')
                ->options(PostCategory::query()
                    ->with(['translations', 'ancestors.translations'])
                    ->get()
                    ->pluck('title_in_browser', 'id')
                    ->sort(SORT_NATURAL | SORT_FLAG_CASE))
                ->apply(function (Builder $builder, mixed $value): void {
                    $id = $this->taxonomyFilterId($value);
                    $category = $id === null ? null : PostCategory::query()->find($id);

                    if ($category === null) {
                        $builder->whereKey([]);

                        return;
                    }

                    $builder->whereHas('categories', static fn (Builder $categories) => $categories->whereDescendantOrSelf($category));
                }),
            BasicFilter::make()
                ->queryString('tag')
                ->options(collect($this->postTagOptions())->pluck('label', 'value'))
                ->apply(function (Builder $builder, mixed $value): void {
                    $id = $this->taxonomyFilterId($value);

                    if ($id === null) {
                        $builder->whereKey([]);

                        return;
                    }

                    $builder->whereHas('postTags', static fn (Builder $tags) => $tags->whereKey($id));
                }),
        ]));
    }

    private function taxonomyFilterId(mixed $value): ?int
    {
        if (is_string($value) && ctype_digit($value)) {
            $value = filter_var(ltrim($value, '0'), FILTER_VALIDATE_INT);
        }

        return is_int($value) && $value > 0 ? $value : null;
    }

    /** @return list<array{value: int, label: string}> */
    private function postTagOptions(): array
    {
        return PostTag::query()->with('translations')->get()->map(static fn (PostTag $tag): array => [
            'value' => (int) $tag->getKey(),
            'label' => $tag->title ?: ($tag->translations->firstWhere('locale', config('app.fallback_locale'))?->title ?: (string) $tag->getKey()),
        ])->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return iterable<Post>
     */
    protected function itemsForPublication(array $ids): iterable
    {
        return Post::query()->whereKey($ids)->with(['translations', 'slugs'])->get();
    }

    /**
     * @param  Post  $item
     */
    protected function validatePublication(Model $item): void
    {
        PostPublicationValidation::validate($item);
    }
}
