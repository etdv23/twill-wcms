<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTagSlug;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTagTranslation;
use Illuminate\Validation\ValidationException;

/**
 * @extends ModuleRepository<PostTag>
 */
class PostTagRepository extends ModuleRepository
{
    use HandleSlugs, HandleTranslations;

    public function __construct(PostTag $model)
    {
        $this->model = $model;
    }

    public function beforeSave(TwillModelContract $object, array $fields): void
    {
        $locales = getLocales();
        $submittedNames = [];
        foreach ($fields['title'] ?? [] as $locale => $title) {
            if (in_array($locale, $locales, true) && is_string($title) && ($slug = PostTagTranslation::titleKey($title)) !== '') {
                $submittedNames[$slug] = 'title';
            }
        }
        foreach ($fields['slug'] ?? [] as $locale => $slug) {
            if (in_array($locale, $locales, true) && is_string($slug) && $slug !== '') {
                $submittedNames[$slug] = 'slug';
            }
        }

        if ($submittedNames !== []) {
            $otherTags = PostTag::query()
                ->when($object->exists, fn ($query) => $query->whereKeyNot($object->getKey()))
                ->select('id');
            $conflict = PostTagTranslation::query()
                ->whereIn('locale', $locales)
                ->whereIn('title_key', array_map('strval', array_keys($submittedNames)))
                ->whereIn('post_tag_id', $otherTags)
                ->value('title_key')
                ?? PostTagSlug::query()
                    ->whereIn('locale', $locales)
                    ->where('active', true)
                    ->whereIn('slug', array_map('strval', array_keys($submittedNames)))
                    ->whereIn('post_tag_id', $otherTags)
                    ->value('slug');

            if ($conflict !== null) {
                throw ValidationException::withMessages([$submittedNames[$conflict] => 'A tag with this name or slug already exists. Choose the existing tag or use a different value.']);
            }
        }

        parent::beforeSave($object, $fields);
    }
}
