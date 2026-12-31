# post-taxonomy Specification

## Purpose

Classify Posts with translated categories and tags. Categories form an ordered three-level hierarchy and determine the main category by assignment order; flat tags can be picked or created inline.

## Requirements

### Requirement: Editors can manage categories
The system SHALL let authorized editors create, edit, publish, unpublish, soft-delete, restore, and permanently delete categories in a Post categories module, each with a translated title, description, and slug. A blank slug SHALL generate from the title; editors SHALL be able to set a custom slug per locale.

#### Scenario: Create a category
- **WHEN** an editor creates a category with a title and saves
- **THEN** the category is stored with a slug generated per locale and appears in the listing

#### Scenario: Unique slugs
- **WHEN** two categories would produce the same slug in a locale, even under different parents
- **THEN** the system keeps the slug unique across all categories in that locale

#### Scenario: Create and edit in the listing modal
- **WHEN** an editor creates a category or opens one for editing from the listing
- **THEN** the editor can change its translated title, slug, and description in a modal without opening a separate edit page

#### Scenario: Invalid custom slug
- **WHEN** an editor enters a custom slug that is not lowercase and hyphenated
- **THEN** the save is rejected with a validation message and the category is unchanged

#### Scenario: Conflicting custom slug
- **WHEN** an editor creates or edits a category with a custom slug already active on another category in the same locale
- **THEN** the save is rejected with a validation message instead of suffixing that custom slug

### Requirement: Categories nest to three levels
Categories SHALL form one hierarchy with a maximum of three levels: top level, child, and grandchild. The system SHALL reject any create, move, or reorder that would place a category below the third level, on the server and not only in the listing.

#### Scenario: Create a grandchild
- **WHEN** an editor adds a child to a category that is already a child of a top-level category
- **THEN** the grandchild is saved

#### Scenario: Reject a fourth level
- **WHEN** an editor adds a child to a grandchild category
- **THEN** the request is rejected and nothing is saved

#### Scenario: Reject a move that deepens a subtree
- **WHEN** an editor moves a category that has children under a child category, so that its children would reach the fourth level
- **THEN** the move is rejected and the hierarchy is unchanged

#### Scenario: Reorder atomically
- **WHEN** a submitted reorder places any category beyond the third level
- **THEN** the whole reorder is rejected and no category moves

### Requirement: Categories can be reordered among siblings
Editors SHALL be able to reorder categories and move them between parents in the listing, and the saved order SHALL be preserved.

#### Scenario: Persist the order
- **WHEN** an editor reorders two sibling categories and reloads the listing
- **THEN** the listing shows the new order

### Requirement: Posts have many ordered categories
Editors SHALL be able to assign any number of categories to a Post from a browser that shows each category with its ancestor path, and the assignment SHALL keep the editor's order. Unpublished categories SHALL remain assignable.

#### Scenario: Assign several categories
- **WHEN** an editor selects three categories in a chosen order and saves
- **THEN** the Post keeps those categories in that order after reopening

#### Scenario: Reorder categories
- **WHEN** an editor drags the third assigned category to the top and saves
- **THEN** the Post lists that category first

#### Scenario: Ambiguous titles
- **WHEN** two categories under different parents share a title
- **THEN** the browser shows each with its parent path so editors can tell them apart

### Requirement: The first category is the main category
The main category of a Post SHALL be its first assigned category in order, among categories that still exist. A Post without categories SHALL have no main category, and the system SHALL NOT store the main category as a separate value.

#### Scenario: Main by order
- **WHEN** a Post has categories A, B, C in that order
- **THEN** its main category is A

#### Scenario: Reordering changes the main category
- **WHEN** an editor moves B to the first position and saves
- **THEN** the main category becomes B

#### Scenario: No categories
- **WHEN** a Post has no categories
- **THEN** it has no main category and is still valid

### Requirement: Deleting a category keeps its Posts
When a category is soft-deleted or permanently deleted, the system SHALL remove its relationships to Posts and SHALL NOT delete or unpublish any Post. A Post whose main category is removed SHALL take its next remaining category as the main one.

#### Scenario: Delete the main category
- **WHEN** an editor deletes category A of a Post with categories A and B
- **THEN** the Post remains, is related only to B, and B is its main category

#### Scenario: Delete the only category
- **WHEN** an editor deletes the only category of a Post
- **THEN** the Post remains with no categories and no main category

### Requirement: Deleting a parent promotes its children
When a category with children is deleted, the system SHALL move its direct children, with their own subtrees, to the deleted category's parent, or to the top level when it had none, keeping their relative order. The result SHALL always respect the three-level limit.

#### Scenario: Promote children
- **WHEN** an editor deletes a top-level category that has two children
- **THEN** both children become top-level categories and are not deleted

#### Scenario: Promote a subtree
- **WHEN** an editor deletes a child category whose own child has a child
- **THEN** the subtree moves up one level under the deleted category's parent

### Requirement: Restoring a category
Restoring a trashed category SHALL return it to the top level, regardless of its former parent. Relationships removed at deletion SHALL NOT be restored.

#### Scenario: Restore a child with a former parent
- **WHEN** an editor restores a trashed child whose parent still exists
- **THEN** the restored category has no parent and appears at the top level

#### Scenario: Restore after the former parent moves
- **WHEN** an editor restores a trashed child after its former parent has moved to the third level
- **THEN** the restored category appears at the top level and the tree stays within three levels

#### Scenario: Relationships stay removed
- **WHEN** an editor restores a deleted category
- **THEN** Posts that were related to it before deletion are not related to it again

### Requirement: Editors can manage tags
The system SHALL let authorized editors create, edit, soft-delete, restore, and permanently delete tags in a Post tags module, each with a translated title and a translated slug generated from the title unless an editor supplies a custom slug. Tags SHALL be flat and SHALL have no publication state.

#### Scenario: Create a tag
- **WHEN** an editor creates a tag with a title and saves
- **THEN** the tag is stored with a slug per locale and appears in the listing

#### Scenario: Translate a tag
- **WHEN** an editor gives a tag different titles in two locales
- **THEN** each locale keeps its own title and slug

#### Scenario: No publication toggle
- **WHEN** an editor opens the tags listing
- **THEN** it offers no publish or unpublish action

#### Scenario: Create and edit in the listing modal
- **WHEN** an editor creates a tag or opens an existing tag for editing from the listing
- **THEN** the translated title and per-locale slug are edited in a modal without opening a separate edit page; blank slugs generate from titles

#### Scenario: Reject duplicate names in the tag modal
- **WHEN** an editor creates or edits a tag whose title in any configured locale matches another tag's normalized name, ignoring case, surrounding whitespace, and accents
- **THEN** the save is rejected with a validation message and the existing tags are unchanged

#### Scenario: Reject duplicate custom slugs
- **WHEN** an editor supplies a custom slug matching another non-deleted tag's name or active slug in any configured locale
- **THEN** the save is rejected instead of silently suffixing the slug

### Requirement: Tag slugs support frontend lookups
Each tag SHALL have an active slug per locale, generated from its translated title unless set by an editor. A frontend SHALL be able to find a non-deleted tag by its active slug in the current locale and retrieve the Posts assigned to it. The package SHALL NOT register a public tag route.

#### Scenario: Look up a tag and its Posts
- **WHEN** a frontend receives a tag slug for the active locale
- **THEN** it can resolve that tag and query its assigned Posts using the tag relationship

#### Scenario: A different locale's slug
- **WHEN** the frontend requests a slug that exists only in another locale
- **THEN** it does not resolve a tag in the current locale

#### Scenario: Changed slug or deleted tag
- **WHEN** an editor changes a tag's slug or deletes a tag
- **THEN** the previous active slug is no longer an active frontend lookup; the frontend decides whether to redirect an old URL

### Requirement: Posts have many tags
Editors SHALL be able to assign any number of tags to a Post from a searchable multi-select, with no order. A tag SHALL be assignable to many Posts.

#### Scenario: Assign tags
- **WHEN** an editor selects two existing tags on a Post and saves
- **THEN** the Post keeps both tags after reopening

#### Scenario: Remove a tag
- **WHEN** an editor removes a tag from a Post and saves
- **THEN** the Post no longer has the tag and the tag still exists

### Requirement: Tags can be created inline
Editors SHALL be able to type a new tag name in a Post's tag field and save, and the system SHALL create the tag during that save and assign it to the Post. The new tag SHALL be active in every configured locale with the typed text as its title in each locale and a slug generated from it.

#### Scenario: Create inline
- **WHEN** an editor types "Product News" as a new tag and saves the Post
- **THEN** a tag titled "Product News" exists in every configured locale and is assigned to the Post

#### Scenario: Refine later
- **WHEN** an editor later edits that tag in the tags module and changes one locale's title
- **THEN** only that locale's title changes

### Requirement: Inline creation reuses existing tags
A typed name whose generated slug matches an existing tag's active slug or the generated slug of an existing tag's title in any configured locale SHALL be assigned to that tag and SHALL NOT create a duplicate, ignoring case, surrounding whitespace, and accents.

#### Scenario: Match ignoring case
- **WHEN** an editor types "NEWS" and a tag "news" exists
- **THEN** the Post is assigned the existing tag and no tag is created

#### Scenario: Match by title after a slug change
- **WHEN** a tag titled "News" has had its slug changed to `updates`, and an editor types "News" in a Post's tag field and saves
- **THEN** the Post is saved and assigned the existing tag, no tag is created, and no validation error is shown

#### Scenario: Same tag typed twice
- **WHEN** an editor types the same new name twice in one save
- **THEN** one tag is created and assigned once

#### Scenario: Numeric names
- **WHEN** an editor types the new name "2024" while a tag with the numeric identifier 2024 exists
- **THEN** the system treats the entry as a new name, not as that existing tag

### Requirement: Inline tag names are validated
A new tag name SHALL be trimmed and SHALL contain at most 200 characters and a generated slug that is not empty. An invalid name SHALL reject the save with a validation message, without saving the Post or creating any tag from the same request.

#### Scenario: Blank name
- **WHEN** an editor submits a blank new tag name
- **THEN** the save is rejected with a validation message

#### Scenario: Name too long
- **WHEN** an editor submits a new tag name of 201 characters
- **THEN** the save is rejected and no tag or Post change is stored

#### Scenario: Name without a usable slug
- **WHEN** an editor submits a new tag name made only of punctuation
- **THEN** the save is rejected because no slug can be generated

### Requirement: Tag creation is atomic with the Post
Tags created inline SHALL be stored only when the Post save succeeds. A failed save SHALL leave no new tags behind.

#### Scenario: Failed save
- **WHEN** a Post save that includes a new tag name fails on another validation rule
- **THEN** the new tag is not created

### Requirement: Deleting a tag keeps its Posts
When a tag is soft-deleted or permanently deleted, the system SHALL remove its relationships to Posts and SHALL NOT delete or change any Post. Restoring a tag SHALL NOT restore removed relationships.

#### Scenario: Delete a tag
- **WHEN** an editor deletes a tag assigned to three Posts
- **THEN** the three Posts remain and none has that tag

#### Scenario: Restore a tag
- **WHEN** an editor restores the deleted tag
- **THEN** the tag exists again with no Posts assigned
