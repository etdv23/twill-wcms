# Twill WCMS

`etdv/twill-wcms` is a Laravel package for [Twill 3](https://github.com/area17/twill/blob/3.x/docs/content/1_docs/index.md): reusable CMS modules (Pages, Posts, Menus), content blocks and icons, shared across sites. Its purpose is to keep behaviour reusable, so put CMS behaviour here and leave public routes and site templates to each host.

## Where things live

- `../../` is the development host, a Laravel app that installs this checkout through a symlinked Composer path repository.
- `src/ServiceProvider.php` wires capsules, admin navigation, blocks, views and publish tags. `CAPSULE_ORDER` sets navigation order.
- `src/Twill/Capsules/{Pages,Posts,Menus}` each hold their models, controllers, repositories, admin routes and migrations.
- `openspec/specs/<capability>/spec.md` is the behaviour spec (the host's `openspec` is a symlink to it). Read the matching spec before changing behaviour and update it in the same change.

## Package skills

Run package checks from this directory and Artisan from the host. Check dependency compatibility against this package's `composer.json`, because the host may have newer dependencies.

- **Testing:** Load [`twill-wcms-testing`](.agents/skills/twill-wcms-testing/SKILL.md) for Pest, Playwright, test database setup, or test failures.
- **Static analysis:** Load [`twill-wcms-static-analysis`](.agents/skills/twill-wcms-static-analysis/SKILL.md) for PHPStan, phpcs, Pint, migrations, or model and repository types.
- **Assets:** Load [`twill-wcms-assets`](.agents/skills/twill-wcms-assets/SKILL.md) for preview CSS/JS, Tailwind, admin Vue components, or publishing package files.
- **Blocks:** Load [`twill-wcms-blocks`](.agents/skills/twill-wcms-blocks/SKILL.md) for block forms, nested editors, stored fields, or rendering.
- **Icons:** Load [`twill-wcms-icons`](.agents/skills/twill-wcms-icons/SKILL.md) for the picker, icon collections, or Blade icons.
- **Posts:** Load [`twill-wcms-posts`](.agents/skills/twill-wcms-posts/SKILL.md) for taxonomy, Post URLs, or Post content rendering.
- **Templates:** Load [`twill-wcms-templates`](.agents/skills/twill-wcms-templates/SKILL.md) for Page/Post layout choices and their stored keys.
- **Metadata:** Load [`twill-wcms-metadata`](.agents/skills/twill-wcms-metadata/SKILL.md) for extra Page/Post fields and typed per-entity reads.
- **Site settings:** Load [`twill-wcms-site-settings`](.agents/skills/twill-wcms-site-settings/SKILL.md) for Settings tabs, SEO defaults, or special Pages.
- **Menus:** Load [`twill-wcms-menus`](.agents/skills/twill-wcms-menus/SKILL.md) for item trees, navigation rendering, or linkable modules.

Read the linked `SKILL.md` directly when working from the host and the skill is absent from the agent's skill list.

## Invariants

- Treat field names, editor identifiers, and relation roles as storage contracts. When changing one, trace admin submission, persistence, revisions, previews and site rendering; account for existing stored data.
- Keep locale and publication checks in the package's public read APIs. Render their resolved output rather than rebuilding URLs or trees from raw records.
- Keep validation and normalization at the package boundary. Render validated style values and URLs, registered icons, and sanitized rich text; use the prepared sandbox frame for Embed code.
