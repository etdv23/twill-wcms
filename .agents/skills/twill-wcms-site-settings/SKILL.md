---
name: twill-wcms-site-settings
description: Enable or extend Twill WCMS Settings tabs, read site identity, contact or SEO defaults, or route the configured home and not-found Pages.
---

# Twill WCMS site settings

## Admin setup

1. In the host run `php artisan vendor:publish --provider='Etdv\Wcms\ServiceProvider' --tag=twill-wcms-settings --no-interaction`. Twill loads sections only from `resources/views/twill/settings/<group>`; the package registers each group only when its folder exists. Preserve host overrides by publishing missing files without `--force` and merging changes to existing files by hand.
2. Use the **Site** tab (`site`) for identity, copyright (`{year}`), and special Pages; **Metadata** (`global-metadata`) for the title pattern (`{title}`, `{site}`), SEO description, share image and indexing switch; and **Contact** (`contact`) for email, phone, address and opening hours. Tagline, default description, address and hours are translated. The default gate allows Admin and Superadmin; override `twill-wcms.manage-site-settings` in the host if needed.
3. Keep group, section and field keys in `SiteSettingsSchema`, then align `views/twill/settings/` and the typed reader. Twill creates section rows when an administrator opens the tab. Sections are root blocks under each `AppSetting`; media and Page browser picks are block relations, not scalar inputs.

## Host rendering

Resolve `app(\Etdv\Wcms\Settings\SiteSettings::class)`. It batches section, media and browser reads on first use per request. Translated values use the app locale, then `translatable.fallback_locale` (defaulting to `app.fallback_locale`).

- **Identity and contact:** `siteName()` defaults to `config('app.name')`; `logo()` returns `?SiteImage`, `favicon()` returns `?SiteFavicon` (`iconUrl`, `appleTouchIconUrl`), `contact()` returns `ContactDetails`, and `copyright()` expands `{year}`.
- **SEO:** pass the entity and optional canonical URL to `seoFor($entity, $url)`, or use `seoForTitle()` without an entity. The result is `SeoData`; entity SEO text takes precedence over entity title/excerpt, and unset description and share image use site defaults. `robots()` gives `noindex, nofollow` or `null`; the host renders the tags.
- **Special Pages:** `homePageOrFallback()` uses the public, localized root `home` Page only when no home pick exists. A configured but unavailable Page can yield `null`. `notFoundPage()` returns the configured Page when public in the locale; otherwise use the host's 404 view. Keep the HTTP 404 status when rendering a configured not-found Page. Change the setting before unpublishing or deleting a Page assigned to either role.

Check both the unset state and configured values in the relevant locale when changing the read path or a fallback.
