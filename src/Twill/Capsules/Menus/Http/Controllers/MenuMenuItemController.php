<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Http\Controllers;

use A17\Twill\Helpers\FlashLevel;
use A17\Twill\Http\Controllers\Admin\NestedModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Breadcrumbs\NestedBreadcrumbs;
use A17\Twill\Services\Forms\Fields\Browser;
use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Radios;
use A17\Twill\Services\Forms\Form;
use A17\Twill\Services\Forms\Options;
use Closure;
use Etdv\Wcms\Twill\Capsules\Menus\Http\Requests\MenuItemRequest;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModule;
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Models\MenuItem;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Services\MenuTreeManager;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Etdv\Wcms\Twill\Components\Fields\IconPicker;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MenuMenuItemController extends NestedModuleController
{
    protected $namespace = 'Etdv\Wcms\Twill\Capsules\Menus';

    protected $moduleName = 'menus.menuItems';

    protected $viewPrefix = 'twill-wcms::admin.menuItems';

    protected $nestedItemsDepth = 3;

    protected function setUpController(): void
    {
        $this->setModelName('MenuItem');
        $this->setTitleColumnKey('label');
        $this->setTitleColumnLabel('Label');
        $this->setTitleFormKey('label');
        $this->setTitleFormLabel('Label');
        $this->setSearchColumns(['label']);
        $this->disablePermalink();
        $this->disablePublish();
        $this->disableBulkPublish();
        $this->enableSkipCreateModal();
        $this->enableReorder();

        $this->middleware(function (Request $request, Closure $next): mixed {
            $this->abortUnlessItemsBelongToRouteMenu($request);

            return $next($request);
        });

        $this->middleware(function (Request $request, Closure $next): mixed {
            return $this->withSubtreeDeleteDisclaimer(fn (): mixed => $next($request));
        }, ['only' => ['index']]);

        $menuId = $this->routeMenuId();

        if ($menuId !== null) {
            $this->setBreadcrumbs(
                NestedBreadcrumbs::make()
                    ->forParent(
                        parentModule: 'menus',
                        module: $this->moduleName,
                        activeParentId: $menuId,
                        repository: MenuRepository::class,
                    )
                    ->label('Menu Items'),
            );
        }
    }

    /**
     * Replaces Twill's unscoped, queued nested reorder with a validated tree write for the route Menu.
     */
    public function reorder(?MenuTreeManager $trees = null): JsonResponse
    {
        $this->authorizeOption('reorder', $this->moduleName);

        $menu = Menu::query()->findOrFail($this->routeMenuId());
        $tree = $this->request->input('ids');

        try {
            if (! is_array($tree)) {
                throw ValidationException::withMessages(['ids' => 'A Menu item tree is required.']);
            }

            ($trees ?? app(MenuTreeManager::class))->reorder($menu, $tree);
        } catch (ValidationException $exception) {
            return new JsonResponse([
                'message' => collect($exception->errors())->flatten()->first(),
                'variant' => FlashLevel::ERROR,
                'errors' => $exception->errors(),
            ], 422);
        }

        $this->fireEvent();

        return $this->respondWithSuccess(
            twillTrans('twill::lang.listing.reorder.success', ['modelTitle' => $this->modelTitle]),
        );
    }

    public function getForm(TwillModelContract $model): Form
    {
        $linkables = app(LinkableModuleRegistry::class);
        $linkedDestinations = [DestinationType::Url->value, DestinationType::Entity->value];

        return Form::make([
            Radios::make()
                ->name('destination_type')
                ->label('Destination')
                ->options(Options::fromArray([
                    DestinationType::None->value => 'No link',
                    DestinationType::Url->value => 'Custom URL',
                    DestinationType::Entity->value => 'Content',
                ]))
                ->default(DestinationType::None->value)
                ->inline()
                ->required(),
            Input::make()
                ->name('url')
                ->label('Custom URL')
                ->note('Relative path, fragment, http(s), mailto:, or tel: link.')
                ->translatable()
                ->required()
                ->connectedTo('destination_type', DestinationType::Url->value),
            Browser::make()
                ->name('linkables')
                ->label('Content')
                ->modules(collect($linkables->modules())
                    ->map(static fn (LinkableModule $module): array => [
                        'name' => $module->modelClass(),
                        'label' => $module->label(),
                    ])
                    ->all())
                ->max(1)
                ->required()
                ->connectedTo('destination_type', DestinationType::Entity->value),
            Checkbox::make()
                ->name('open_in_new_tab')
                ->label('Open in a new tab')
                ->connectedTo('destination_type', $linkedDestinations),
            IconPicker::make()
                ->name('icon_key')
                ->label('Icon'),
        ]);
    }

    /**
     * MenuItems have no publication state, and new items return to the tree by default so creation
     * does not pass through an intermediate edit page.
     */
    public function getSubmitOptions(EloquentModel $item): ?array
    {
        $options = $item->exists
            ? [
                ['name' => 'update', 'text' => 'Update'],
                ['name' => 'update-close', 'text' => 'Update and return to items'],
                ['name' => 'update-new', 'text' => 'Update and add another item'],
            ]
            : [
                ['name' => 'create-close', 'text' => 'Create and return to items'],
                ['name' => 'create-new', 'text' => 'Create and add another item'],
                ['name' => 'create', 'text' => 'Create and keep editing'],
            ];

        $options[] = ['name' => 'cancel', 'text' => twillTrans('twill::lang.publisher.cancel')];

        return ['draft' => $options, 'live' => $options, 'update' => $options];
    }

    /**
     * The edit form has no parent field, but Twill submits the parent captured when the page loaded.
     * Dropping it keeps a stale form from undoing a reorder; hierarchy changes only through reorder().
     */
    protected function performUpdate($item): void
    {
        $this->request->offsetUnset('parent_id');

        parent::performUpdate($item);
    }

    public function getFormRequestClass(): string
    {
        return MenuItemRequest::class;
    }

    protected function routeMenuId(): ?int
    {
        $menu = $this->request->route('menu');

        return is_numeric($menu) ? (int) $menu : null;
    }

    /**
     * Twill's shared delete dialog is static, so the MenuItem listing temporarily replaces its disclaimer
     * while the response renders and restores it for later requests in the same process.
     */
    private function withSubtreeDeleteDisclaimer(Closure $render): mixed
    {
        $locale = (string) config('twill.locale', config('twill.fallback_locale', 'en'));
        $key = 'lang.listing.dialogs.delete.disclaimer';
        $translator = app('translator');
        $translator->load('twill', 'lang', $locale);
        $original = $translator->get("twill::$key", [], $locale);

        $translator->addLines([
            $key => 'The item and all of its sub-items will be moved to the trash. Restoring the item restores its sub-items.',
        ], $locale, 'twill');

        try {
            return $render();
        } finally {
            $translator->addLines([$key => $original], $locale, 'twill');
        }
    }

    /**
     * Route-model lookups use global MenuItem IDs, so every item named by the route or request body
     * must belong to the non-deleted Menu in the URL.
     */
    private function abortUnlessItemsBelongToRouteMenu(Request $request): void
    {
        $menuId = $request->route('menu');

        if (! is_numeric($menuId) || ! Menu::query()->whereKey((int) $menuId)->exists()) {
            abort(404);
        }

        $ids = collect([$request->route('menuItem'), $request->input('id')]);
        $bulkIds = $request->input('ids');

        // Bulk actions send comma-separated IDs, but reorder sends a tree. MenuTreeManager checks that
        // tree's shape and Menu ownership, so a malformed payload reports a validation error here
        // rather than being read as an unowned ID and rejected as missing.
        if (is_string($bulkIds) && $request->route()?->getActionMethod() !== 'reorder') {
            $ids = $ids->merge(explode(',', $bulkIds));
        }

        $ids = $ids
            ->filter(static fn (mixed $id): bool => $id !== null && $id !== '')
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return;
        }

        $ownedCount = MenuItem::withTrashed()
            ->where('menu_id', (int) $menuId)
            ->whereIn('id', $ids->all())
            ->count();

        if ($ownedCount !== $ids->count()) {
            abort(404);
        }
    }
}
