<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Repositories;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Models\Model;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleBrowsers;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostTag;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostPublicationValidation;
use Etdv\Wcms\Twill\Capsules\Posts\Support\PostTagResolver;
use Etdv\Wcms\Twill\Components\Support\AccordionValidation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupValidation;
use Etdv\Wcms\Twill\Components\Support\EmbedBlockSubmission;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveValidation;
use Etdv\Wcms\Twill\Components\Support\RichTextBlockContent;
use Etdv\Wcms\Twill\Components\Support\RichTextSanitizer;
use Etdv\Wcms\Twill\Components\Support\SubmittedBlocks;
use Etdv\Wcms\Twill\Repositories\Behaviours\HandleMetadata;
use Etdv\Wcms\Twill\Repositories\Behaviours\HandleTemplate;
use Illuminate\Validation\ValidationException;

/**
 * @extends ModuleRepository<Post>
 */
class PostRepository extends ModuleRepository
{
    use HandleBlocks {
        afterSaveHandleBlocks as private saveSubmittedBlocks;
    }
    use HandleBrowsers {
        afterSaveHandleBrowsers as private saveSubmittedBrowsers;
    }
    use HandleMedias, HandleMetadata, HandleSlugs, HandleTemplate, HandleTranslations;
    use HandleRevisions {
        createRevisionIfNeeded as private createTwillRevision;
        hydrateHandleRevisions as private hydrateTwillRevisions;
        hydrateObject as private hydrateRevisionObject;
    }

    public function __construct(Post $model)
    {
        $this->model = $model;
        $this->browsers = [
            'categories' => ['moduleName' => 'postCategories', 'positionAttribute' => 'position'],
        ];
    }

    /**
     * Content is sanitized before Twill stores revisions or original data, which both see the raw fields.
     */
    public function create(array $fields): TwillModelContract
    {
        return parent::create(EmbedBlockSubmission::normalize($this->sanitizeContent($fields)));
    }

    public function update(int|string $id, array $fields): TwillModelContract
    {
        return parent::update($id, EmbedBlockSubmission::normalize($this->sanitizeContent($fields)));
    }

    public function createRevisionIfNeeded(TwillModelContract $object, array $fields): array
    {
        return $this->createTwillRevision($object, EmbedBlockSubmission::normalize($this->sanitizeContent($fields)));
    }

    public function createForPreview(array $fields): TwillModelContract
    {
        return parent::createForPreview($this->sanitizeContent($fields));
    }

    /**
     * Previews hydrate from submitted fields or stored revision payloads, which may predate sanitizing.
     */
    protected function hydrateObject(TwillModelContract $object, array $fields): TwillModelContract
    {
        return $this->hydrateRevisionObject($object, $this->sanitizeContent($fields));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function sanitizeContent(array $fields): array
    {
        if (isset($fields['content']) && is_array($fields['content'])) {
            $fields['content'] = app(RichTextSanitizer::class)->sanitizeTranslations($fields['content']);
        }

        return RichTextBlockContent::sanitizeSubmission($fields);
    }

    public function beforeSave(TwillModelContract $object, array $fields): void
    {
        // A host may unregister one of the allowed blocks; the remaining ones stay usable.
        $allowed = array_filter(array_map(static fn (string $name): ?string => TwillBlocks::findByName($name)?->component, Post::AFTER_CONTENT_BLOCKS));
        foreach ($fields['blocks'] ?? [] as $block) {
            if (! in_array($block['type'] ?? null, $allowed, true) || ($block['editor_name'] ?? null) !== Post::AFTER_CONTENT_EDITOR) {
                throw ValidationException::withMessages(['blocks' => 'Select an allowed block in the After content editor.']);
            }
        }

        AccordionValidation::validateSubmission($fields['blocks'] ?? []);
        PostsArchiveValidation::validateSubmission($fields['blocks'] ?? []);
        ButtonsGroupValidation::validateSubmission($fields['blocks'] ?? []);
        if ($fields['published'] ?? $object->published) {
            PostsArchiveValidation::validatePublicationSubmission($fields['blocks'] ?? []);
            ButtonsGroupValidation::validatePublicationSubmission($fields['blocks'] ?? [], SubmittedBlocks::publishedLocales($fields));
        }

        $categories = collect($fields['browsers']['categories'] ?? []);
        if ($categories->isNotEmpty()) {
            $ids = $categories->pluck('id')->all();
            if (count(PostCategory::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id')->all()) !== count($ids)) {
                throw ValidationException::withMessages(['browsers.categories' => 'Select existing categories without duplicates.']);
            }
        }

        parent::beforeSave($object, $fields);
    }

    public function afterSaveHandleBlocks(Model $object, array $fields): void
    {
        if (array_key_exists('blocks', $fields)) {
            $this->saveSubmittedBlocks($object, $fields);
        }
    }

    public function afterSaveHandleBrowsers($object, $fields): void
    {
        if (array_key_exists('browsers', $fields)) {
            $this->saveSubmittedBrowsers($object, $fields);
        }
    }

    public function afterSaveOriginalData(TwillModelContract $model, array $fields): void
    {
        if (array_key_exists('post_tag_selection', $fields)) {
            $ids = app(PostTagResolver::class)->resolve($fields['post_tag_selection'] ?? []);
            $model->postTags()->sync($ids);
            $fields['post_tag_selection'] = array_map(static fn (int $id): array => ['id' => $id], $ids);
        }

        parent::afterSaveOriginalData($model, $fields);
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);
        $fields['post_tag_selection'] ??= $object->postTags->map(static fn (PostTag $tag): array => [
            'id' => (int) $tag->getKey(),
        ])->values()->all();

        return $fields;
    }

    public function hydrateHandleRevisions(TwillModelContract $object, array $fields): TwillModelContract
    {
        $categories = collect($fields['browsers']['categories'] ?? []);
        $categoryIds = PostCategory::query()->whereKey($categories->pluck('id')->all())->pluck('id')->all();
        $fields['browsers']['categories'] = $categories
            ->filter(static fn (array $category): bool => in_array((int) $category['id'], $categoryIds, true))->values()->all();

        $object = $this->hydrateTwillRevisions($object, $fields);
        $selection = collect($fields['post_tag_selection'] ?? []);
        $ids = PostTag::query()->whereKey($selection->pluck('id')->filter()->all())->pluck('id')->all();
        $object->setAttribute('post_tag_selection', $selection
            ->filter(static fn (array $tag): bool => isset($tag['name']) || in_array($tag['id'] ?? null, $ids, true))
            ->values()->all());

        return $object;
    }

    public function afterSave(TwillModelContract $object, array $fields): void
    {
        parent::afterSave($object, $fields);

        if ($object->published) {
            PostPublicationValidation::validate($object->fresh(), $fields['slug'] ?? []);
        }
    }

    public function afterUpdateBasic(TwillModelContract $object, array $fields): void
    {
        parent::afterUpdateBasic($object, $fields);

        if ($fields['published'] ?? false) {
            PostPublicationValidation::validate($object->fresh());
        }
    }
}
