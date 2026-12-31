# Block types

Paths in this reference start at the package root. The admin partials are the source for field names and translation flags; block classes and their support classes define accepted values and prepared view data.

## Grid and Group

- Grid's `grid_items` editor accepts only Grid column. A Grid column's `grid_column_items` editor excludes Grid and Grid column. Group's `group_items` editor excludes Group, Grid and Grid column.
- The Grid form stores `mobile_columns`, `tablet_columns`, `desktop_columns`; its column stores the corresponding `*_span` keys. The form values are complete utilities such as `md:grid-cols-6` and `md:col-span-3`; `Columns` also accepts numeric values. Each breakpoint accepts 1–12 with defaults 1/12/12, and tablet and desktop start at `md` and `lg`. A span larger than its grid count creates implicit columns.
- Grid owns `gap` and vertical `alignment`; a column's `alignment` defaults to `inherit`. Both have `anchor` and `html_classes`; spacing prefixes are `grid` and `grid_column`.

## Gallery

In Twill, add up to 20 images via the non-translated `gallery_images` media role (crops under `twill-wcms.default_crops.image_media`). The title and media-free rich-text description are translated. `gallery_presentation` defaults to `grid`; `carousel` exposes the `gallery_show_controls` and `gallery_show_indicators` switches, both on unless saved off. Spacing, `gallery_anchor` and `gallery_html_classes` are shared across locales.

The site template expects image records with `src`, `full`, `alt`, `caption`, `width` and `height`. The 16:9 carousel fits the whole image and has no autoplay; initialize TW Elements Carousel in the host where using this markup (see `resources/assets/js/wcms-preview.js`). The host can initialize a lightbox such as LiteLight once; the package supplies `data-lightbox` with the larger image URL and a unique `data-lightbox-group` per gallery.

## Posts Archive

Editors choose `posts_archive_source`: `selected` (default, ordered `posts` browser picks), `category` (one `postCategories` pick, including its descendants), or `featured` (Posts starred in the listing). For category or featured, `posts_archive_count` is 1–12 and defaults to 12. These sources are queried on render, newest first. `posts_archive_layout` is `grid` (1/2/3 columns) or `vertical`. Title and description are translated; layout, sources, browsers and wrapper options are shared.

Drafts can omit a required browser selection; publishing requires the selection appropriate to the source. `PostsArchiveQuery` excludes the owning Post (including nested blocks) and Posts without a public URL in the current locale. The view emits nothing for an empty list. Override `site/components/post-card.blade.php` in the namespaced host views to change cards: it gets `$post` with `url`, `title`, `excerpt`, `date`, `image`, `imageAlt`, plus `$headingLevel`.

## Buttons Group and Banner

Both use the `button` repeater (`buttons_group_buttons` or `banner_buttons`). Buttons Group supports up to six buttons with `buttons_group_alignment` (`left`, `center`, `right`). Each button has a translated `label` and custom `url`; shared fields select `destination_type` (`url` or `entity`), one `linkables` browser pick for Content, `open_in_new_tab`, `style`, `radius`, `icon_key`, and `icon_position`. See `ButtonGroup` for defaults and the option lists; use `adminEditUrl` on custom linkable models so Twill can show their edit links.

Resolve Content destinations through the [linkable module registry](../../twill-wcms-menus/references/rendering.md#linkable-modules) for the current locale. `ButtonGroup` drops buttons with no localized label or usable URL. Publication requires complete Buttons Group entries; Banner does not require complete buttons. When overriding a form or render template, keep `admin/partials/fields/button.blade.php` and `site/components/button-group.blade.php` aligned with the repeater contract.

## Embed and Rich text

The Embed block stores translated `embed_code` and shared alignment, spacing, anchor and classes. Paste an accepted iframe, or a script snippet matching a host-configured profile in `twill-wcms.embed.script_providers`. `EmbedBlockSubmission` normalizes saves and revisions; `EmbedSnippet` reapplies the current policy when preparing frame attributes, so removing a profile also stops existing snippets from rendering. Script profiles render in a sandboxed `srcdoc` with their own CSP. Render the prepared attributes, never the editor's raw snippet in the host document.

Rich text uses the `text` block identifier and `RichTextSanitizer`; its iframe policy is shared with Embed, but script profiles are exclusive to Embed. See the [Embed](../../../../openspec/specs/embed-block/spec.md) and [Rich Text](../../../../openspec/specs/rich-text/spec.md) specs for policy and preview paths.
