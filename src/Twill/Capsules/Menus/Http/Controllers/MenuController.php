<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\ModuleController;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Listings\Columns\NestedData;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;

class MenuController extends ModuleController
{
    protected $moduleName = 'menus';

    protected $viewPrefix = 'twill-wcms::admin.menus';

    protected function setUpController(): void
    {
        $this->setPermalinkBase('');
        $this->withoutLanguageInPermalink();
        $this->disablePermalink();
    }

    public function getCreateForm(): Form
    {
        return Form::make([
            Input::make()
                ->name('title')
                ->label(twillTrans('twill::lang.modal.title-field'))
                ->translatable()
                ->required(),
            Input::make()
                ->name('slug')
                ->label('Slug')
                ->note('Stable lowercase key used by site templates, for example main-navigation.')
                ->required(),
        ]);
    }

    protected function getIndexTableColumns(): TableColumns
    {
        $columns = parent::getIndexTableColumns();

        $columns->add(
            Text::make()
                ->field('slug')
                ->title('Slug')
                ->sortable(),
        );

        $columns->add(
            NestedData::make()
                ->field('menuItems')
                ->title('Item')
                ->sortable(),
        );

        return $columns;
    }
}
