---
name: twill-wcms-metadata
description: Declare, edit, or read per-entity metadata for Twill WCMS Pages and Posts, or give another entity revision-aware metadata.
---

# Twill WCMS entity metadata

1. Declare a key under `pages.metadata` or `posts.metadata` in the host config. For example, `'_noindex' => ['type' => 'boolean']` is shared across locales; `'_og_title' => ['translated' => true, 'rules' => ['max:90']]` is per locale. Supported types are `string` (default), `integer`, `float`, `boolean` and `array`; extra rules apply after the type rule, to each submitted value. For rule objects use `MetadataRegistry::register(Page::class, MetadataField::translated('_og_title')->rules([...]))` from a host provider instead of config. Declarations apply to subclasses. Keep keys unique and distinct from model attributes.
2. Add a Twill form field named exactly after the custom key, with `:translated="true"` for translated values. The package already declares `_seo_title` and `_seo_description` and includes a shared SEO fieldset; `_seo_image` is a media role, not a metadata row. A translated submission maps configured locale codes to values. Saves update only submitted keys/locales; empty data reads as `null`.
3. Read with `$page->metadataValue('_og_title', 'vi')` or `$page->metadataValues()` for all declared keys. Omitting the locale uses the app locale; untranslated keys ignore the locale. Values return in their declared type and translated values do not fall back. Eager-load `metadata` for lists; keep stale rows invisible by reading through the declaration-aware API.

For a new entity, add `HasMetadata` to the model and `HandleMetadata` to the repository. Merge `MetadataRegistry::rulesFor(Entity::class)` into its request rules. Use `Metadata::defineTable($table, 'events')` for the metadata table and add `EventMetadata extends Metadata` next to `Event` (or set `protected string $metadataModel`). The table uses `object_id`, `locale`, `meta_key` and `meta_value`; `*` marks shared values. Verify a saved value reloads in the edit form, is visible in preview, and restores with a revision where the entity supports revisions.

For site-wide SEO defaults, use the [site settings skill](../twill-wcms-site-settings/SKILL.md).
