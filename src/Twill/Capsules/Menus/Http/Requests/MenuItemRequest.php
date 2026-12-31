<?php

namespace Etdv\Wcms\Twill\Capsules\Menus\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;
use Etdv\Wcms\Icons\IconRegistry;
use Etdv\Wcms\Icons\Rules\RegisteredIconKey;
use Etdv\Wcms\Twill\Capsules\Menus\Rules\SafeMenuUrl;
use Etdv\Wcms\Twill\Capsules\Menus\Support\MenuUrlPolicy;
use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
use Illuminate\Validation\Rule;

class MenuItemRequest extends Request
{
    /**
     * @return array<string, mixed>
     */
    public function rulesForCreate(): array
    {
        return $this->menuItemRules();
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesForUpdate(): array
    {
        return $this->menuItemRules();
    }

    /**
     * @return array<string, mixed>
     */
    public function menuItemRules(): array
    {
        $fallbackLocale = (string) config('app.fallback_locale');
        $safeUrl = new SafeMenuUrl(app(MenuUrlPolicy::class));

        return [
            'label' => ['required', 'array'],
            'label.*' => ['nullable', 'string', 'max:200'],
            "label.$fallbackLocale" => ['required', 'string', 'max:200'],
            'menu_id' => ['prohibited'],
            'parent_id' => ['nullable', 'integer', 'min:0'],
            'destination_type' => ['required', Rule::enum(DestinationType::class)],
            'url' => ['exclude_unless:destination_type,url', 'required', 'array'],
            'url.*' => ['exclude_unless:destination_type,url', 'nullable', 'string', 'max:2048', $safeUrl],
            "url.$fallbackLocale" => ['exclude_unless:destination_type,url', 'required', 'string', 'max:2048', $safeUrl],
            'browsers.linkables' => ['exclude_unless:destination_type,entity', 'required', 'array', 'size:1'],
            'browsers.linkables.*.id' => ['exclude_unless:destination_type,entity', 'required', 'integer'],
            'browsers.linkables.*.endpointType' => ['exclude_unless:destination_type,entity', 'required', 'string'],
            'open_in_new_tab' => ['sometimes', 'boolean'],
            'icon_key' => ['nullable', 'string', new RegisteredIconKey(app(IconRegistry::class))],
        ];
    }
}
