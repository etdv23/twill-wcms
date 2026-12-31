# posts-archive-block Specification

## Purpose
Let editors show a short list of Posts as cards inside other content, either hand-picked or filled automatically from a category or from the featured Posts, without ever exposing a Post that visitors cannot open.

## Requirements

### Requirement: Editors choose one source of Posts
Posts Archive SHALL offer a Source setting with Selected posts, Category and Featured posts, defaulting to Selected posts. The form SHALL show only the fields of the chosen source, and SHALL keep values entered for the other sources. Only the chosen source SHALL affect validation and public output.

#### Scenario: Add a new block
- **WHEN** an editor adds a Posts Archive
- **THEN** Source is Selected posts, the Posts field is shown, and the category and number of posts fields are hidden

#### Scenario: Switch source and back
- **WHEN** an editor picks three Posts, switches Source to Category, and switches back
- **THEN** the three Posts are still selected in the same order

#### Scenario: Ignore the other source
- **WHEN** a saved block has Source set to Category and also holds previously selected Posts
- **THEN** only Posts from the category are rendered

#### Scenario: Unknown stored source
- **WHEN** a block with a missing or unsupported source is rendered
- **THEN** it renders its selected Posts

### Requirement: Editors can select up to 12 Posts
With Source set to Selected posts, the block SHALL let editors search, pick and reorder up to 12 Posts. Saving more than 12 SHALL be rejected with a message on that field, for drafts as well as published content.

#### Scenario: Reach the limit
- **WHEN** an editor has selected 12 Posts
- **THEN** the field does not let them add a thirteenth

#### Scenario: Reorder Posts
- **WHEN** an editor moves the last Post to the first position, saves and reopens
- **THEN** the form and the public list both show the new order

#### Scenario: Submit too many Posts
- **WHEN** a draft is submitted with 13 selected Posts
- **THEN** the save is rejected with a message on the Posts field, and the saved content is unchanged

### Requirement: Editors can fill the list from a category
With Source set to Category, the block SHALL let editors pick one category, shown with its ancestor path, and SHALL offer an optional number of posts from 1 to 12. Saving a number outside that range SHALL be rejected with a message on that field, for drafts as well as published content.

#### Scenario: Leave the number blank
- **WHEN** an editor picks a category, leaves the number of posts blank and saves
- **THEN** the save succeeds

#### Scenario: Number out of range
- **WHEN** an editor submits 0 or 13 as the number of posts with Source set to Category
- **THEN** the save is rejected with a message on that field

### Requirement: Editors can fill the list with featured Posts
With Source set to Featured posts, the block SHALL list the available Posts marked as featured, newest first by publish start date, or by creation date without one. It SHALL offer the same optional number of posts as Category, with the same limits, and SHALL list at most that number, or 12 when it is blank or unusable.

#### Scenario: Limit featured Posts
- **WHEN** five available Posts are featured and the number of posts is 3
- **THEN** the three newest featured Posts are listed, and no other Post

#### Scenario: Newest featured Post is a draft
- **WHEN** the number of posts is 3 and the newest featured Post is a draft
- **THEN** the three newest available featured Posts are listed

#### Scenario: Featured mark changes
- **WHEN** an editor features or unfeatures a Post in the Posts listing
- **THEN** the list reflects it the next time the page is rendered, without editing the block

#### Scenario: Switch between Category and Featured posts
- **WHEN** an editor enters 4 as the number of posts for Category and switches Source to Featured posts
- **THEN** the category field is hidden and the number of posts is still 4

### Requirement: Publishing requires the chosen source to be filled
Publishing a Page or Post SHALL require every Posts Archive in it, at any nesting depth, to have at least one selected Post or a category, according to its Source. Featured posts SHALL need no selection. This SHALL apply when publishing from the form, when saving content that is already published, and to the listing's single and bulk publish actions. A failed check SHALL say what is missing and leave the content and its publication state unchanged. Drafts SHALL be saved without this check.

#### Scenario: Save an incomplete draft
- **WHEN** an editor saves a draft whose block has no Posts, or has Source set to Category and no category
- **THEN** the draft is saved, and the block reopens with its other values

#### Scenario: Publish without Posts
- **WHEN** an editor publishes a Page whose block has Source set to Selected posts and no Post
- **THEN** publishing is rejected with a message on the Posts field, and the Page stays a draft

#### Scenario: Publish without a category
- **WHEN** an editor publishes a Post whose block has Source set to Category and no category
- **THEN** publishing is rejected with a message on the category field, and the Post stays a draft

#### Scenario: Publish with Featured posts
- **WHEN** an editor publishes a Page whose block has Source set to Featured posts and no Post is featured
- **THEN** the Page is published

#### Scenario: Incomplete nested block
- **WHEN** the incomplete block is nested in a Group or a Grid column
- **THEN** publishing is rejected in the same way

#### Scenario: Publish from the listing
- **WHEN** an editor publishes a draft with an incomplete block from the listing, alone or in bulk
- **THEN** the action is rejected with a message, and no selected item is published

#### Scenario: Selected Posts are unavailable
- **WHEN** an editor publishes a Page whose block selects only unpublished Posts
- **THEN** the Page is published

### Requirement: Category lists show the newest Posts
A category list SHALL contain available Posts assigned to the category or any of its descendants, each once, newest first by publish start date, or by creation date without one. It SHALL contain at most the chosen number of posts, or 12 when the number is blank or unusable.

#### Scenario: Include subcategories
- **WHEN** the chosen category has a Post and its grandchild category has another Post
- **THEN** both Posts are listed

#### Scenario: Post in several matching categories
- **WHEN** a Post belongs to both the chosen category and one of its subcategories
- **THEN** it is listed once

#### Scenario: Limit applies to available Posts
- **WHEN** the number of posts is 3 and the newest Post in the category is a draft
- **THEN** the three newest available Posts are listed

#### Scenario: New Post is published
- **WHEN** a newer Post is published in the category
- **THEN** it appears first the next time the page is rendered, without editing the block

#### Scenario: Category is deleted
- **WHEN** the chosen category has been deleted
- **THEN** the block lists no Posts and raises no error

### Requirement: Only available Posts are listed
The block SHALL list only Posts that have a public URL in the current locale. Posts that are unpublished, trashed, outside their publication dates, or inactive in that locale SHALL be left out without raising an error or leaving a gap.

#### Scenario: Selected Post becomes unavailable
- **WHEN** one of four selected Posts is unpublished
- **THEN** the other three render in their saved order, and the editor still shows all four as selected

#### Scenario: Post not translated
- **WHEN** a selected Post is active in English only and the page is viewed in Vietnamese
- **THEN** that Post is not listed

### Requirement: A Post does not list itself
A Posts Archive placed in a Post's content, at any nesting depth, SHALL NOT list that Post, whichever source is used.

#### Scenario: Related Posts by category
- **WHEN** a Post in the category News contains a block set to News with 3 posts
- **THEN** the block lists the three newest other available Posts in News

#### Scenario: Post selects itself
- **WHEN** a Post's block has that same Post among its selected Posts
- **THEN** the other selected Posts are listed and that Post is not

### Requirement: Title and description introduce the list
The block SHALL provide an optional translated plain-text title and an optional translated rich-text description limited to formatting, lists and links. They SHALL render before the list, with the title escaped. A field without readable text SHALL render no element.

#### Scenario: Both are present
- **WHEN** a block with a title and a formatted description is rendered
- **THEN** the title heading comes first, then the description with its formatting, then the Posts

#### Scenario: Both are blank
- **WHEN** a block has no title and a description containing only `<p></p>`
- **THEN** the list renders without a heading or description element

### Requirement: Posts render as cards
Each listed Post SHALL render as one card in a list arranged by the Layout setting. A card SHALL show the Post's cover image with its alternative text, publication date, title and excerpt. A missing cover or excerpt SHALL render no element. The title SHALL be the card's only link, SHALL point to the Post's public URL, and SHALL be clickable across the whole card. A card SHALL NOT have a button.

#### Scenario: Complete Post
- **WHEN** a Post with a cover image and an excerpt is listed
- **THEN** its card shows the image, date, linked title and excerpt

#### Scenario: Open a Post
- **WHEN** a visitor clicks anywhere on a card, including its image or excerpt
- **THEN** the browser opens that Post

#### Scenario: Keyboard navigation
- **WHEN** a visitor moves through the list with the Tab key
- **THEN** each card takes focus once, on its title link, with a visible focus indicator

#### Scenario: Minimal Post
- **WHEN** a Post has neither a cover image nor an excerpt
- **THEN** its card shows the date and linked title, with no empty image or paragraph

#### Scenario: Heading order
- **WHEN** blocks with and without a title are rendered
- **THEN** card titles are one level below the block title, or take its level when there is none

### Requirement: Editors choose the card layout
The block SHALL offer a Layout setting, shared across locales, with Grid and Vertical list, defaulting to Grid. Grid SHALL show one column on mobile, two on tablet and three on desktop. Vertical list SHALL show one card per row at every width. A missing or unsupported stored value SHALL render as Grid.

#### Scenario: Narrow column
- **WHEN** a block set to Vertical list sits in a narrow Grid column on desktop
- **THEN** each card fills the width of that column, one below the other

#### Scenario: Block saved before the setting existed
- **WHEN** a block without a stored layout is rendered
- **THEN** its cards render as Grid

### Requirement: An empty list renders nothing
When no Post can be listed, the public block SHALL render no output, including its title, description and wrapper.

#### Scenario: Nothing available
- **WHEN** every selected Post is unpublished
- **THEN** the page renders without the block and without an error

### Requirement: Posts Archive spacing and advanced settings
The form SHALL show a "Block settings" disclosure with a Layout tab holding the Layout setting, a Spacing tab holding the shared per-side controls and an Advanced tab holding Anchor and Additional HTML classes. These settings and the source fields SHALL be shared across locales. The public block SHALL omit an invalid anchor and drop unsupported class fragments.

#### Scenario: Save settings
- **WHEN** an editor sets padding, margin, the anchor `news` and the class `featured`, saves and reopens
- **THEN** the values are still set, and the public wrapper has the matching spacing, `id="news"` and the class

#### Scenario: Unsafe anchor or classes
- **WHEN** a saved block has an anchor containing spaces and classes with some unsupported characters
- **THEN** no `id` is emitted, the unsupported fragments are dropped, and the Posts still render
