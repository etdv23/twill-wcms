<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Illuminate\Validation\Rule;

class MenuRequest extends Request
{
    /**
     * @return array<string, mixed>
     */
    public function rulesForCreate(): array
    {
        return $this->menuRules();
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesForUpdate(): array
    {
        $menu = $this->route('menu');
        $menuId = $menu instanceof Menu ? $menu->getKey() : $menu;

        return $this->menuRules(is_numeric($menuId) ? (int) $menuId : null);
    }

    /**
     * @return array<string, mixed>
     */
    private function menuRules(?int $ignoreMenuId = null): array
    {
        $fallbackLocale = (string) config('app.fallback_locale');
        $uniqueSlug = Rule::unique('menus', 'slug');

        if ($ignoreMenuId !== null) {
            $uniqueSlug->ignore($ignoreMenuId);
        }

        return [
            'published' => ['sometimes', 'boolean'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $uniqueSlug,
            ],
            'title' => ['required', 'array'],
            'title.*' => ['nullable', 'string', 'max:200'],
            "title.$fallbackLocale" => ['required', 'string', 'max:200'],
        ];
    }
}
