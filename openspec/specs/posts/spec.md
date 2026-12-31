# posts Specification

## Purpose

Let editors create, schedule, publish, feature and revise localized Posts with rich-text bodies and a curated after-content block area. Provide localized links while leaving site routes and templates to the host.

## Requirements

### Requirement: Editors can manage Posts
The system SHALL let authorized editors create, edit, publish, unpublish, soft-delete, restore, and permanently delete Posts from a Posts module in the Twill admin, with a listing that shows each Post's title, publication state, and featured state.

#### Scenario: Create a draft
- **WHEN** an editor creates a Post and saves it without publishing
- **THEN** the Post is stored as an unpublished draft and appears in the Posts listing

#### Scenario: Trash and restore
- **WHEN** an editor soft-deletes a Post and later restores it
- **THEN** the Post returns to the listing with its content, categories, and tags intact

#### Scenario: Permanent deletion
- **WHEN** an editor permanently deletes a trashed Post
- **THEN** the Post and its category and tag relationships are removed, and no category or tag is deleted

### Requirement: Titles and excerpts are translated
Each Post SHALL have a title and an excerpt for every configured locale, stored independently per locale, with each locale able to be active or inactive separately.

#### Scenario: Independent locales
- **WHEN** an editor writes different titles in two locales and saves
- **THEN** each locale keeps its own title and excerpt after reopening the Post

#### Scenario: Inactive locale
- **WHEN** a locale is not active on a published Post
- **THEN** that locale's content is stored but the Post is not available in that locale

### Requirement: Slugs are generated per locale
The system SHALL generate a slug for each locale from that locale's title, let editors edit it, and keep slugs unique per locale across Posts. An edited slug SHALL use the same lowercase, hyphen-separated format that Post categories and tags require.

#### Scenario: Generated slug
- **WHEN** an editor saves a Post with the title "Hello World" in a locale
- **THEN** the Post has the slug `hello-world` in that locale

#### Scenario: Duplicate title
- **WHEN** a second Post is saved with a title that yields an existing slug in the same locale
- **THEN** the system keeps slugs unique instead of overwriting the first

#### Scenario: Invalid edited slug
- **WHEN** an editor submits the slug `Hello World!` for a locale
- **THEN** the save is rejected with a validation message on that locale's slug

### Requirement: Publishing requires a title and slug
A Post SHALL be publishable only when every active locale has a non-blank title and a non-blank slug. The rule SHALL apply on every publication path: the listing toggle, bulk publish, saving a published Post, and activating a locale. Drafts, inactive locales, and the content body SHALL NOT be validated.

#### Scenario: Reject a blank title
- **WHEN** an editor publishes a Post whose active locale has a blank title
- **THEN** publication fails with a message identifying the locale, and the previous state is unchanged

#### Scenario: Reject a cleared slug
- **WHEN** an editor clears the slug of an active locale and saves a published Post
- **THEN** the save is rejected with a message identifying the locale

#### Scenario: Empty content is allowed
- **WHEN** an editor publishes a Post that has a title and slug but empty content
- **THEN** publication succeeds

#### Scenario: Draft may be empty
- **WHEN** an editor saves an unpublished Post with a blank title and empty content
- **THEN** the draft is saved without validation errors

#### Scenario: Bulk publish
- **WHEN** an editor bulk-publishes several Posts and one has an active locale with no title
- **THEN** the system rejects the request and publishes none of the Posts

### Requirement: Posts can be scheduled
Each Post SHALL have optional publish start and end dates. When both are set, the end date SHALL NOT be earlier than the start date. A Post SHALL count as available only when it is published, inside any start and end dates, not trashed, and active in the requested locale.

#### Scenario: Future start date
- **WHEN** a published Post has a publish start date in the future
- **THEN** it is not available until that date

#### Scenario: Past end date
- **WHEN** a published Post has a publish end date in the past
- **THEN** it is not available

#### Scenario: End date before start date
- **WHEN** an editor saves a Post whose publish end date is earlier than its publish start date
- **THEN** the save is rejected with a validation message on the end date and the stored schedule is unchanged

#### Scenario: Open-ended schedule
- **WHEN** an editor sets only a start date or only an end date
- **THEN** the Post is saved without a schedule validation error

### Requirement: Posts can be featured
The system SHALL let editors mark any number of Posts as featured from the Posts listing and through bulk action, and SHALL store featured as a single non-translated boolean that defaults to false.

#### Scenario: Feature a Post
- **WHEN** an editor toggles featured on a Post in the listing
- **THEN** the Post is stored as featured and the listing shows it as featured

#### Scenario: Several featured Posts
- **WHEN** an editor features a second Post
- **THEN** the first Post remains featured

### Requirement: Posts carry a plain author name
Each Post SHALL have an optional author name of at most 255 characters, shared by all locales, stored as text and not linked to any user or author record.

#### Scenario: Save an author
- **WHEN** an editor enters an author name and saves
- **THEN** the same name is shown in every locale after reopening the Post

#### Scenario: Name too long
- **WHEN** an editor enters an author name longer than 255 characters
- **THEN** the save is rejected with a validation message

### Requirement: Posts have one cover image
Each Post SHALL accept one optional cover image from the media library, shared by all locales and cropped to a 16:9 ratio.

#### Scenario: Choose a cover
- **WHEN** an editor selects a cover image and saves
- **THEN** the Post keeps that image with a 16:9 crop in every locale

### Requirement: Posts have SEO metadata
Each Post SHALL have a translated SEO title, a translated SEO description, and a translated social-sharing image, edited in a collapsible SEO section of the form. SEO values SHALL be accepted only for configured locales, and the SEO values shown after restoring a revision SHALL be those stored in that revision.

#### Scenario: Per-locale SEO values
- **WHEN** an editor enters different SEO titles for two locales and saves
- **THEN** each locale keeps its own SEO title after reopening the Post

#### Scenario: Unknown SEO locale
- **WHEN** a request submits an SEO title or description keyed by a locale that is not configured, including a key longer than a locale code
- **THEN** the save is rejected with a validation message and no SEO value is stored for that key

#### Scenario: Restore a revision's SEO values
- **WHEN** an editor changes a Post's SEO title, saves, and then restores the earlier revision
- **THEN** the restored form shows the SEO title stored in that earlier revision

### Requirement: Posts keep revisions
The system SHALL store a revision each time an editor saves a Post, and SHALL let editors preview and restore earlier revisions, including content and block content.

#### Scenario: Restore a revision
- **WHEN** an editor restores an earlier revision of a Post
- **THEN** the form shows that revision's title, content, blocks, categories, and tags

### Requirement: Post modules are grouped in admin navigation
The admin navigation SHALL list Posts as a primary item directly after Pages. Posts, Post categories, and Post tags SHALL appear as secondary items under Posts, in that order, each with a readable title. Posts SHALL remain the active primary item while an editor visits either taxonomy module.

#### Scenario: Navigation order
- **WHEN** an editor opens the Twill admin
- **THEN** the primary navigation shows Pages, Posts, and then the remaining modules, while Posts' secondary navigation shows Posts, Post categories, and Post tags in that order

#### Scenario: Taxonomy navigation stays under Posts
- **WHEN** an editor opens Post categories or Post tags
- **THEN** Posts is active in primary navigation and the current taxonomy is active in secondary navigation

### Requirement: Posts provide no public delivery
The system SHALL NOT register public routes, controllers, or views for Posts, categories, or tags. Frontends SHALL be responsible for mapping stored data to pages.

#### Scenario: No public routes
- **WHEN** the application's routes are listed after the package is installed
- **THEN** no public route belongs to Posts, categories, or tags

### Requirement: Editors can select taxonomy filters on the Posts index
The Posts index SHALL offer optional, single-select Category and Tag filters in its Filters panel. Options SHALL use translated titles with the existing fallback behavior, and category options SHALL show their full ancestor path. Unpublished categories SHALL remain selectable; deleted categories and tags SHALL NOT be offered.

#### Scenario: Distinguish categories with the same title
- **WHEN** an editor opens the Category filter and two categories are titled News under different parents
- **THEN** the options show their translated paths, such as Company / News and Products / News

#### Scenario: Include assignable unpublished categories
- **WHEN** the listing has an unpublished category, a deleted category, and a deleted tag
- **THEN** the unpublished category remains an option and neither deleted term is offered

### Requirement: The category filter matches the selected branch
Selecting a category SHALL include Posts assigned to that category or any of its descendants. Each matching Post SHALL appear and count at most once, regardless of how many matching categories it has or where they appear in its assignment order.

#### Scenario: Include direct and descendant assignments
- **WHEN** an editor selects Company
- **THEN** Posts assigned to Company, Company / News, or Company / News / Releases match, and Posts assigned only outside that branch or to no category do not

#### Scenario: Count each Post once
- **WHEN** a Post is assigned to multiple categories in the selected branch and its main category is outside the branch
- **THEN** it appears once and contributes one to the filtered pagination total

### Requirement: Taxonomy filters combine with existing listing filters
Selecting a tag SHALL match only Posts assigned to that tag. Active taxonomy selections SHALL combine with each other, title search, and the selected status tab so that only Posts satisfying every active condition are listed. Each taxonomy filter SHALL have an All option that removes only its own condition.

#### Scenario: Filter by tag alone
- **WHEN** an editor selects Product with Category set to All
- **THEN** only Posts assigned to Product match, regardless of their categories

#### Scenario: Combine taxonomy, search, and status
- **WHEN** an editor selects Company, selects Product, searches by title, and selects the Draft tab
- **THEN** only drafts satisfying the search and both taxonomy selections are listed

#### Scenario: Clear the category selection
- **WHEN** an editor changes Category to All while a tag is selected
- **THEN** the category restriction is removed and the tag restriction remains active

### Requirement: Post content is translated rich text
Each Post SHALL have a body for every configured locale, edited in the package's enhanced rich-text editor and stored as HTML sanitized against an allowlist of the elements and attributes that editor produces. The body SHALL be optional and SHALL be stored independently per locale. Content the editor can produce, including iframe embeds pasted from providers, SHALL survive sanitization unchanged in meaning.

#### Scenario: Write per-locale content
- **WHEN** an editor writes different body text in two locales and saves
- **THEN** each locale keeps its own body after reopening the Post

#### Scenario: Empty body
- **WHEN** an editor saves a Post with no body text
- **THEN** the Post is saved without a validation error

#### Scenario: Editor formatting is preserved
- **WHEN** an editor saves a body with headings, bold and italic text, lists, a blockquote, a link opening in a new tab, and an inline image with alignment and explicit width and height
- **THEN** after reopening the Post and in the preview, all of that formatting, the link target and the image's alignment and dimensions are unchanged

#### Scenario: Script content is removed
- **WHEN** a crafted request saves a body containing a `script` element, an `onerror` attribute, or a link with a `javascript:` URL
- **THEN** the stored body contains none of them, the remaining text is kept, and previewing the Post executes no injected script

#### Scenario: Iframe embed is preserved
- **WHEN** an editor saves a body containing an iframe inserted from embed code with an absolute HTTP or HTTPS source
- **THEN** the iframe source, alignment, and responsive presentation survive sanitization and reopening

#### Scenario: Unsafe iframe source is removed
- **WHEN** a crafted request saves an iframe with a `javascript:`, `data:`, protocol-relative, or relative source
- **THEN** the invalid iframe is removed and surrounding content is kept

### Requirement: Post content supports media-library images
The Post content editor SHALL provide the same image action, placement, alignment, and persistence behavior as the Rich Text block, using Twill's media library.

#### Scenario: Insert an image
- **WHEN** an editor inserts an image from the media library into the body and saves
- **THEN** the image remains in the body at the same position after reopening the Post

#### Scenario: Revision keeps images
- **WHEN** an editor restores a revision whose body contained an image
- **THEN** the restored body contains that image

### Requirement: After-content blocks are restricted
Posts SHALL offer a block area named `after_content`, shown below the body, whose top-level blocks are limited to Accordion, Banner, Image, Group, Grid, Posts Archive, Buttons Group, and Embed. No other block, including Rich Text and any block registered later, SHALL be offered at the top level of this area.

#### Scenario: Allowed blocks
- **WHEN** an editor opens the block picker in the after-content area
- **THEN** it offers only Accordion, Banner, Image, Group, Grid, Posts Archive, Buttons Group, and Embed

#### Scenario: Newly registered block
- **WHEN** the package registers an additional block type
- **THEN** the after-content picker does not offer it until Posts explicitly allow it

#### Scenario: Blocks stay separate from the body
- **WHEN** an editor adds blocks and saves
- **THEN** the blocks are stored in the `after_content` area and the body is unchanged

### Requirement: Blocks are the only structured area
The Post body SHALL NOT embed blocks inside the text, and Posts SHALL NOT offer a block area besides `after_content`.

#### Scenario: Single block area
- **WHEN** an editor opens the Post form
- **THEN** the form has one rich-text body and one block area, `after_content`

### Requirement: Accordion rules apply to Posts
An Accordion in a Post's after-content area SHALL obey the same structure and publication rules as an Accordion on a Page, validated for each locale being published, without validating the Post body.

#### Scenario: Incomplete accordion on publish
- **WHEN** an editor publishes a Post whose Accordion has an item with no title in an active locale
- **THEN** publication fails and identifies the item and field

#### Scenario: Incomplete accordion in a draft
- **WHEN** an editor saves a draft with the same incomplete Accordion
- **THEN** the draft is saved

### Requirement: Content links can target Pages and Posts
The link picker of the Post content editor SHALL let editors browse and choose any module registered as linkable, with Pages and Posts registered by default, and SHALL store the selection as a Twill internal link. The Rich Text block's link picker SHALL offer the same destinations.

#### Scenario: Link to a Post
- **WHEN** an editor selects a Post in the content link picker
- **THEN** the link is stored as an internal link to that Post

#### Scenario: Link to a Page
- **WHEN** an editor selects a Page in the content link picker
- **THEN** the link is stored as an internal link to that Page

#### Scenario: Extended registry
- **WHEN** another module is registered as linkable
- **THEN** it appears in the link picker without changing the picker

### Requirement: Posts are linkable destinations
Posts SHALL be registered as linkable destinations so that internal links and menu entries can target them. A Post's link SHALL be the configured URL prefix followed by the Post's slug in the requested locale, and a Post that is not available in that locale SHALL have no link.

#### Scenario: Internal link resolution
- **WHEN** a stored internal link to an available Post is resolved with the prefix `blog`
- **THEN** it resolves to `/blog/` followed by the Post's slug in the current locale

#### Scenario: Unavailable Post
- **WHEN** a stored internal link targets a Post that is unpublished, trashed, or inactive in the locale
- **THEN** the link does not resolve to the Post's URL

### Requirement: The Post URL prefix is configurable
The package SHALL provide `twill-wcms.posts.url_prefix` as the path prefix for the Twill permalink display, menu entity links, and resolved rich-text Post links. The prefix SHALL default to `blog` when omitted, SHALL ignore leading and trailing slashes, and SHALL allow an explicit empty string to place the slug at the site root. The setting SHALL be used only for building links and SHALL NOT register any route.

#### Scenario: Custom prefix
- **WHEN** the prefix is set to `/news/`
- **THEN** a Post with the slug `hello` links to `/news/hello`
- **AND** the Twill permalink display, menu entity link, and resolved rich-text link use that path

#### Scenario: No Post prefix override
- **WHEN** the host omits the Post prefix
- **THEN** a Post with the slug `hello` links to `/blog/hello`

#### Scenario: Explicit root prefix
- **WHEN** the host sets the Post prefix to an empty string
- **THEN** a Post with the slug `hello` links to `/hello`
- **AND** the package registers no public route for it
