<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\NestedModuleController;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use Etdv\Wcms\Twill\Capsules\Posts\Services\PostCategoryTreeManager;
use Illuminate\Http\JsonResponse;

class PostCategoryController extends NestedModuleController
{
    protected $moduleName = 'postCategories';

    protected $viewPrefix = 'twill-wcms::admin.post-categories';

    protected $showOnlyParentItemsInBrowsers = false;

    protected $indexWith = ['translations', 'ancestors.translations'];

    protected $nestedItemsDepth = PostCategoryTreeManager::MAX_LEVELS - 1;

    protected $defaultOrders = ['position' => 'asc', 'id' => 'asc'];

    protected function setUpController(): void
    {
        $this->enableReorder();
        $this->disableEditor();
        $this->enableEditInModal();
        $this->disablePermalink();
    }

    public function getCreateForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label('Title')->translatable()->required(),
            Input::make()->name('slug')->label('Slug')->translatable()
                ->note('Optional on creation; leave blank to generate from the title.'),
            Input::make()->name('description')->label('Description')->type('textarea')->translatable(),
        ]);
    }

    public function reorder(): JsonResponse
    {
        $this->authorizeOption('reorder', $this->moduleName);
        $data = $this->request->validate(['ids' => ['present', 'array']]);
        app(PostCategoryTreeManager::class)->reorder($data['ids']);
        $this->fireEvent();

        return $this->respondWithSuccess(twillTrans('twill::lang.listing.reorder.success', ['modelTitle' => $this->modelTitle]));
    }
}
