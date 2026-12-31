<?php

namespace Etdv\Wcms\Settings\Http;

use A17\Twill\Http\Controllers\Admin\AppSettingsController;
use A17\Twill\Models\AppSetting;
use A17\Twill\Models\Contracts\TwillModelContract;
use Etdv\Wcms\Settings\SettingsServiceProvider;
use Etdv\Wcms\Settings\SiteSettings;
use Etdv\Wcms\Settings\SiteSettingsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Override;

/**
 * Twill checks `availableWhen` on the form but not on save. Replacing the controller in the
 * container enforces the same gate on writes, including when routes are cached.
 */
class GuardedAppSettingsController extends AppSettingsController
{
    #[Override]
    public function update(int|TwillModelContract $id, ?int $submoduleId = null): JsonResponse
    {
        $setting = $id instanceof AppSetting ? $id : AppSetting::query()->findOrFail($id);

        abort_unless($setting->getSettingGroup()->isAvailable(), 403);

        $response = parent::update($id, $submoduleId);

        if (array_key_exists((string) $setting->name, SiteSettingsSchema::GROUPS)) {
            app(SiteSettings::class)->flush();
        }

        return $response;
    }

    public static function canManageSiteSettings(): bool
    {
        $user = auth('twill_users')->user();

        return $user !== null && Gate::forUser($user)->allows(SettingsServiceProvider::MANAGE_ABILITY);
    }
}
