---
name: twill-wcms-blocks
description: Add, configure, or render Twill WCMS blocks. Use for block forms, stored fields, nested editors, shared spacing, previews, and block-specific host integrations.
---

# Twill WCMS blocks

1. Find the block identifier in `src/Twill/Components/Blocks`, then check the editor's allowlist. The Page editor excludes `grid-column`; the Post editor uses `Post::AFTER_CONTENT_BLOCKS`. An unrestricted host editor must explicitly exclude `grid-column`.
2. Trace the stored field from `views/admin/partials/blocks/<id>.blade.php` through `src/Twill/Components/BlockFormField` and the block component to `views/site/blocks/<id>.blade.php`. Use Banner or Group as a model. Most blocks prepare view data in `src/Twill/Components/Support`; Grid, Grid column, Accordion and Rich text prepare it in `render()` with shared helpers. Use `input()` or `translatedInput()` for content, Twill media and browser APIs for relations, and the named editor for nested content.
3. Keep validation and normalization out of Blade. Reuse `Spacing`, `Border`, `Gradient` and `BlockPresentation`. `auto` adds no margin-side utility; `0` adds a real zero. `Spacing::wrapperClasses()` centres eligible wrappers unless both horizontal margins are explicit or the block is inside a Group. Grid columns are placed by the grid; Rich text centres only at the top level. Validate inline style values and keep Tailwind utilities visible to the scanner; see the [assets skill](../twill-wcms-assets/SKILL.md).
4. Render Pages with `$page->renderBlocks()` and named editors with Twill's `BlockRenderer::fromEditor($model, $editor)->render()`. Override one template at `resources/views/vendor/twill-wcms/site/blocks/<id>.blade.php` in the host. Compare with the package preview when investigating differences.
5. When changing a field, verify save, reload and render with the same key. For fields used by nested blocks or publication checks, verify the nested or publish path too; for markup changes, verify both the host integration and Twill preview where affected.

Read the [block reference](references/block-types.md) for Grid/Group nesting, Gallery assets, Posts Archive cards, Buttons Group/Banner links, or Embed security boundaries. Use the matching `openspec/specs/` entry for a behaviour change.
