---
name: twill-wcms-templates
description: Configure the Page or Post Template select, work with revisioned template keys, or apply ContentTemplate layout flags in host Blade views.
---

# Twill WCMS templates

1. Configure `pages.templates` or `posts.templates` in the host's `config/twill-wcms.php`. Each list starts with `default` (contained, header and footer), `full-width` (uncontained, header and footer), and `blank` (uncontained, no header or footer). Overrides merge by key and by the supplied fields. A new key gets a headline label and flags defaulting to `true`; `false` removes a key except `default`, which is always available.
2. In the Page or Post sidebar, select **Template**. Build custom forms from `Page::templates()->selectOptions()` or `Post::templates()->selectOptions()`. The `template` column is a single key shared across locales and captured in revisions. Validate saves against the entity's own list; previously stored keys outside that list resolve to `default`.
3. In host Blade, resolve `$page->contentTemplate()` or `$post->contentTemplate()` to a `ContentTemplate` (`key`, `label`, `contained`, `header`, `footer`). Apply `contained` to the content wrapper and separately condition the host header and footer on the corresponding flags. The package preview applies `contained`; the host supplies its own site chrome.

When changing the list, check the editor choices and the rendered layout, including an existing entry whose key was removed.
