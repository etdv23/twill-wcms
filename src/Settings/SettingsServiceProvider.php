<?php

namespace Etdv\Wcms\Settings;

use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Http\Controllers\Admin\AppSettingsController;
use A17\Twill\Models\User;
use A17\Twill\Services\Settings\SettingsGroup;
use Etdv\Wcms\Settings\Http\GuardedAppSettingsController;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Register only groups with published section files: Twill reads them from host views and fails on missing folders.
 */
final class SettingsServiceProvider extends ServiceProvider
{
    /**
     * Gate for seeing, opening and saving the site settings groups. Define it in the host to change who may.
     */
    public const MANAGE_ABILITY = 'twill-wcms.manage-site-settings';

    /**
     * @var list<string>
     */
    public const MANAGER_ROLES = ['SUPERADMIN', 'Admin'];

    #[Override]
    public function register(): void
    {
        $this->app->scoped(SiteSettings::class);
        $this->app->bind(AppSettingsController::class, GuardedAppSettingsController::class);
    }

    public function boot(): void
    {
        $this->registerCrops();
        $this->registerGate();
        self::registerGroups();
    }

    /**
     * @return list<string>
     */
    public static function registerGroups(): array
    {
        return array_values(array_filter(
            array_keys(SiteSettingsSchema::GROUPS),
            static fn (string $group): bool => self::registerGroup($group),
        ));
    }

    public static function registerGroup(string $group): bool
    {
        if (! is_dir(SiteSettingsSchema::sectionDirectory($group))) {
            return false;
        }

        TwillAppSettings::registerSettingsGroup(
            SettingsGroup::make()
                ->name($group)
                ->label(SiteSettingsSchema::GROUPS[$group]['label'])
                ->availableWhen(static fn (): bool => GuardedAppSettingsController::canManageSiteSettings()),
        );

        return true;
    }

    private function registerGate(): void
    {
        if (Gate::has(self::MANAGE_ABILITY)) {
            return;
        }

        Gate::define(
            self::MANAGE_ABILITY,
            static fn (mixed $user): bool => $user instanceof User && in_array($user->role_value, self::MANAGER_ROLES, true),
        );
    }

    private function registerCrops(): void
    {
        $crops = (array) config('twill.block_editor.crops', []);

        config(['twill.block_editor.crops' => $crops + SiteSettingsSchema::CROPS]);
    }
}
