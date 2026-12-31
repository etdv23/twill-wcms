<?php

use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Components\BlockFormField\RichTextFormField;
use Illuminate\Database\Eloquent\Model;

it('offers the Pages endpoint in the rich-text link picker', function () {
    $pages = ['label' => 'Pages', 'value' => moduleRoute('pages', action: 'browser', absolute: false)];

    expect(RichTextFormField::make()->getEndpoints())->toContain($pages);
});

it('offers newly registered linkable modules in the rich-text link picker', function () {
    $field = RichTextFormField::make();

    app(LinkableModuleRegistry::class)->register(new class implements LinkableModule
    {
        public function modelClass(): string
        {
            return Menu::class;
        }

        public function label(): string
        {
            return 'Test destination';
        }

        public function moduleName(): string
        {
            return 'menus';
        }

        public function eagerLoads(): array
        {
            return [];
        }

        public function isAvailable(Model $model, string $locale): bool
        {
            return false;
        }

        public function url(Model $model, string $locale): ?string
        {
            return null;
        }
    });

    $endpoint = ['label' => 'Test destination', 'value' => moduleRoute('menus', action: 'browser', absolute: false)];

    expect($field->getEndpoints())->toContain($endpoint);
});
