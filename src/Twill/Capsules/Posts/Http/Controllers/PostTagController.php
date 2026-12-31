<?php

namespace Etdv\Wcms\Twill\Capsules\Posts\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;

class PostTagController extends ModuleController
{
    protected $moduleName = 'postTags';

    protected $defaultOrders = ['title' => 'asc', 'post_tags.id' => 'asc'];

    protected function setUpController(): void
    {
        $this->disablePublish();
        $this->disableBulkPublish();
        $this->disableEditor();
        $this->enableEditInModal();
        $this->disablePermalink();
    }

    public function getCreateForm(): Form
    {
        return Form::make([
            Input::make()->name('title')->label('Title')->translatable()->required(),
            Input::make()->name('slug')->label('Slug')->translatable()
                ->note('Optional on creation; leave blank to generate from the title. Used in tag URLs.'),
        ]);
    }
}
