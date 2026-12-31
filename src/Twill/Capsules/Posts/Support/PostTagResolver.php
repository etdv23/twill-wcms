<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Support;

use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTagSlug;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTagTranslation;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostTagRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PostTagResolver
{
    public function __construct(private readonly PostTagRepository $tags) {}

    /**
     * @return list<int>
     */
    public function resolve(array $selection): array
    {
        $locales = getLocales();
        $existing = array_fill_keys(PostTag::query()->orderBy('id')->lockForUpdate()->pluck('id')->all(), true);
        $ids = [];

        foreach ($selection as $entry) {
            if (! is_array($entry) || count($entry) !== 1) {
                throw ValidationException::withMessages(['post_tag_selection' => 'Choose an existing tag or enter a new name.']);
            }

            if (isset($entry['id']) && is_int($entry['id']) && isset($existing[$entry['id']])) {
                $ids[] = $entry['id'];

                continue;
            }

            $name = is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            $slug = Str::slug($name);
            if ($slug === '' || mb_strlen($name) > 200) {
                throw ValidationException::withMessages(['post_tag_selection' => 'Enter a tag name of up to 200 characters that can produce a slug.']);
            }

            $match = PostTagSlug::query()->whereIn('locale', $locales)->where('active', true)->where('slug', $slug)
                ->whereIn('post_tag_id', array_keys($existing))->orderBy('post_tag_id')->lockForUpdate()->first();
            $match ??= PostTagTranslation::query()->whereIn('locale', $locales)->where('title_key', $slug)
                ->whereIn('post_tag_id', array_keys($existing))->orderBy('post_tag_id')->lockForUpdate()->first();
            if ($match !== null) {
                $ids[] = (int) $match->post_tag_id;

                continue;
            }

            $tag = $this->tags->create([
                'title' => array_fill_keys($locales, $name),
                'languages' => array_map(static fn (string $locale): array => ['value' => $locale, 'published' => true], $locales),
            ]);
            $id = (int) $tag->getKey();
            $existing[$id] = true;
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }
}
