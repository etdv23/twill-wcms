<?php

namespace Etdv\Wcms\Twill\Capsules\Pages\Http\Controllers;

use A17\Twill\Http\Controllers\Admin\NestedModuleController as BaseModuleController;
use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Settings\SpecialPageGuard;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Components\Support\AccordionValidation;
use Etdv\Wcms\Twill\Components\Support\ButtonsGroupValidation;
use Etdv\Wcms\Twill\Components\Support\PostsArchiveValidation;
use Etdv\Wcms\Twill\Controllers\Behaviours\ValidatesPublication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\View;
use Override;

class PageController extends BaseModuleController
{
    /** @use ValidatesPublication<Page> */
    use ValidatesPublication;

    protected $moduleName = 'pages';

    protected $viewPrefix = 'twill-wcms::admin.pages';

    protected $previewView = 'twill-wcms::site.page';

    protected $showOnlyParentItemsInBrowsers = true;

    protected $nestedItemsDepth = 2;

    /**
     * @param  array<int, int|string>  $ids
     * @return iterable<Page>
     */
    protected function itemsForPublication(array $ids): iterable
    {
        return Page::query()->whereKey($ids)->cursor();
    }

    /**
     * @param  Page  $item
     */
    protected function validatePublication(Model $item): void
    {
        AccordionValidation::validatePublication($item);
        PostsArchiveValidation::validatePublication($item);
        ButtonsGroupValidation::validatePublication($item);
    }

    /**
     * @param  Page  $item
     */
    protected function validateUnpublication(Model $item): void
    {
        app(SpecialPageGuard::class)->assertMayUnpublish($item);
    }

    #[Override]
    public function destroy(int|TwillModelContract $id, ?int $submoduleId = null): JsonResponse
    {
        return $this->deletionError([$id instanceof Page ? $id->getKey() : $id]) ?? parent::destroy($id, $submoduleId);
    }

    #[Override]
    public function bulkDelete(): JsonResponse
    {
        return $this->deletionError(explode(',', $this->request->string('ids')->toString())) ?? parent::bulkDelete();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    private function deletionError(array $ids): ?JsonResponse
    {
        $guard = app(SpecialPageGuard::class);

        foreach (Page::query()->whereKey($ids)->cursor() as $page) {
            if ($message = $guard->messageFor($page)) {
                return $this->respondWithError($message);
            }
        }

        return null;
    }

    protected function setUpController(): void
    {
        $this->setPermalinkBase(Page::urlPrefix());
        $this->withoutLanguageInPermalink();
        $this->enableReorder();
    }

    #[Override]
    protected function form(?int $id, ?TwillModelContract $item = null): array
    {
        $form = parent::form($id, $item);
        $page = $form['item'];

        if ($page instanceof Page && ! $page->isRoot()) {
            foreach (getLocales() as $locale) {
                $ancestors = $page->ancestorSlugPath($locale);
                if ($ancestors !== null) {
                    $form['localizedPermalinkBase'][$locale] = $ancestors;
                }
            }

            View::share('form', $form);
        }

        return $form;
    }
}
