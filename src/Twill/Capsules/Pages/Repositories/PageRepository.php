<?php

namespace Etdv\Wcms\Twill\Capsules\Pages\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleNesting;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleTranslations;
use A17\Twill\Repositories\ModuleRepository;
use Etdv\Wcms\Settings\SpecialPageGuard;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Components\Support\AccordionValidation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupValidation;
use Etdv\Wcms\Twill\Components\Support\EmbedBlockSubmission;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveValidation;
use Etdv\Wcms\Twill\Components\Support\RichTextBlockContent;
use Etdv\Wcms\Twill\Components\Support\SubmittedBlocks;
use Etdv\Wcms\Twill\Repositories\Behaviours\HandleMetadata;
use Etdv\Wcms\Twill\Repositories\Behaviours\HandleTemplate;

/**
 * @extends ModuleRepository<Page>
 */
class PageRepository extends ModuleRepository
{
    use HandleBlocks, HandleMedias, HandleMetadata, HandleNesting, HandleSlugs, HandleTemplate, HandleTranslations;
    use HandleRevisions {
        createRevisionIfNeeded as private createTwillRevision;
    }

    public function __construct(Page $model)
    {
        $this->model = $model;
    }

    public function create(array $fields): TwillModelContract
    {
        return parent::create($this->prepareSubmittedContent($fields));
    }

    public function update(int|string $id, array $fields): TwillModelContract
    {
        return parent::update($id, $this->prepareSubmittedContent($fields));
    }

    public function createRevisionIfNeeded(TwillModelContract $object, array $fields): array
    {
        return $this->createTwillRevision($object, $this->prepareSubmittedContent($fields));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function prepareSubmittedContent(array $fields): array
    {
        return EmbedBlockSubmission::normalize(RichTextBlockContent::sanitizeSubmission($fields));
    }

    public function hydrate(TwillModelContract $model, array $fields): TwillModelContract
    {
        return parent::hydrate($model, RichTextBlockContent::sanitizeSubmission($fields));
    }

    public function beforeSave(TwillModelContract $object, array $fields): void
    {
        if ($object->published && array_key_exists('published', $fields) && ! $fields['published']) {
            app(SpecialPageGuard::class)->assertMayUnpublish($object);
        }

        AccordionValidation::validateSubmission($fields['blocks'] ?? []);
        PostsArchiveValidation::validateSubmission($fields['blocks'] ?? []);
        ButtonsGroupValidation::validateSubmission($fields['blocks'] ?? []);
        if ($fields['published'] ?? $object->published) {
            $locales = SubmittedBlocks::publishedLocales($fields);

            AccordionValidation::validatePublicationSubmission($fields['blocks'] ?? [], $locales);
            PostsArchiveValidation::validatePublicationSubmission($fields['blocks'] ?? []);
            ButtonsGroupValidation::validatePublicationSubmission($fields['blocks'] ?? [], $locales);
        }

        parent::beforeSave($object, $fields);
    }

    public function afterUpdateBasic(TwillModelContract $object, array $fields): void
    {
        parent::afterUpdateBasic($object, $fields);
        if ($fields['published'] ?? false) {
            AccordionValidation::validatePublication($object);
            PostsArchiveValidation::validatePublication($object);
            ButtonsGroupValidation::validatePublication($object);
        }
    }
}
