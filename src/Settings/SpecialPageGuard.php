<?php

namespace Etdv\Wcms\Settings;

use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Illuminate\Validation\ValidationException;

final class SpecialPageGuard
{
    public function __construct(private readonly SiteSettings $settings) {}

    /**
     * @throws ValidationException when the Page is configured as the home or not-found page
     */
    public function assertMayUnpublish(Page $page): void
    {
        $this->assertHasNoRole($page, 'published');
    }

    /**
     * @throws ValidationException when the Page is configured as the home or not-found page
     */
    public function assertMayDelete(Page $page): void
    {
        $this->assertHasNoRole($page, 'id');
    }

    public function messageFor(Page $page): ?string
    {
        return match ($this->settings->roleOf($page)) {
            SiteSettings::ROLE_HOME => __("This page is the site's home page. Choose another home page in Site settings before unpublishing or deleting it."),
            SiteSettings::ROLE_NOT_FOUND => __("This page is the site's not-found page. Choose another not-found page in Site settings before unpublishing or deleting it."),
            default => null,
        };
    }

    private function assertHasNoRole(Page $page, string $field): void
    {
        $message = $this->messageFor($page);

        if ($message !== null) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
