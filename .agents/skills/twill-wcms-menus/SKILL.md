---
name: twill-wcms-menus
description: Manage Twill WCMS Menus and their item tree, resolve or render localized navigation, or register a linkable content module for Menus and buttons.
---

# Twill WCMS Menus

1. In **Menus**, create a Menu with a translated title and stable `slug`, then open **Manage Menu Items**. The Menu owns publication; items are ordered by sibling `position` and nested up to four levels via `parent_id`. Use the item controller/repository and `MenuTreeManager` for edits and reorder so parent, depth and ownership checks apply.
2. Choose **No link**, **Custom URL**, or **Content** (`destination_type` values `none`, `url`, `entity`). Items have a translated `label` and custom `url`; Content uses the single-select `linkables` browser, persisted as the `linkable_type`/`linkable_id` morph pair. `open_in_new_tab` and `icon_key` are shared across locales. Validate custom URLs with `MenuUrlPolicy`: relative paths, named fragments, `http(s)`, `mailto:` and `tel:` are accepted.
3. Resolve by slug using the request-scoped `MenuResolver` and render its immutable read models. Branch on `isLink()` for anchors and always render children, including those below grouping items or unavailable destinations. Use the [checked rendering example](references/rendering.md#rendering-markup).
4. For a new Content destination, follow the [linkable module contract](references/rendering.md#linkable-modules). Verify the browser lists the entry and the resolved URL is correct for an available locale and absent when the entry is unavailable.
