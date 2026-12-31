# menus Specification

## Purpose

Let editors manage named menus and their translated, ordered links in Twill. Let site code resolve published menus by slug into safe, immutable trees without exposing persistence models.

## Requirements

### Requirement: Editors can manage named menus
The system SHALL let authorized editors create, edit, publish, unpublish, soft-delete, restore, and permanently delete menus with a required translated title and a required stable slug.

#### Scenario: Create a menu
- **WHEN** an editor creates a menu with a fallback-locale title and a valid unused slug
- **THEN** the system saves the menu and makes its item-management screen available

#### Scenario: Publish a menu
- **WHEN** an editor publishes a menu
- **THEN** the menu and all of its items become eligible for public resolution

#### Scenario: Unpublish a menu
- **WHEN** an editor unpublishes a menu
- **THEN** the menu and every item it owns become unavailable to public resolution

### Requirement: Menu slugs are stable unique lookup keys
The system SHALL store each menu slug as a non-translated, globally unique, lowercase URL-safe lookup key and SHALL NOT change it automatically after menu creation.

#### Scenario: Title changes
- **WHEN** an editor changes a menu title
- **THEN** the menu slug remains unchanged

#### Scenario: Editor changes a slug
- **WHEN** an editor explicitly replaces a slug with another valid unused slug
- **THEN** the system saves the replacement lookup key

#### Scenario: Duplicate active slug
- **WHEN** an editor submits a slug already held by another active menu
- **THEN** the system rejects the slug as non-unique

#### Scenario: Duplicate soft-deleted slug
- **WHEN** an editor submits a slug held by a soft-deleted menu
- **THEN** the system rejects the slug until the existing menu is renamed or permanently deleted

### Requirement: Menu items are managed in their menu context
The system SHALL provide menu-scoped, full-page MenuItem creation and editing, and SHALL preserve the owning Menu for the MenuItem's lifetime.

#### Scenario: Open a menu tree
- **WHEN** an editor chooses to manage items for a Menu
- **THEN** the system displays only that Menu's item hierarchy and parent-aware navigation

#### Scenario: Create an item
- **WHEN** an editor creates an item from a Menu's item-management screen
- **THEN** the system assigns the item to that Menu without presenting an editable Menu selector

#### Scenario: Cross-menu item request
- **WHEN** an editor attempts to view, update, parent, or reorder a MenuItem through a different Menu's route
- **THEN** the system rejects the operation

### Requirement: Menu item hierarchy is ordered and limited to four levels
The system SHALL let editors order and nest MenuItems within their owning Menu, SHALL scope nested-set operations by Menu, and SHALL reject any hierarchy deeper than four levels. Depth checks for a move SHALL include every descendant of the moved item. Hierarchy SHALL change only through creation and reorder; saving an existing MenuItem's edit form SHALL NOT change its parent. Reorder SHALL check item ownership atomically with the tree write.

#### Scenario: Reorder within a menu
- **WHEN** an editor submits a valid reordered tree containing only items owned by the current Menu
- **THEN** the system persists the sibling order and parent relationships

#### Scenario: Reject a fifth level
- **WHEN** a create, move, or reorder operation would place an item at level five
- **THEN** the system rejects the operation without partially changing the tree

#### Scenario: Reject moving a subtree too deep
- **WHEN** an item with a child is moved under a level-three item, so the child would be at level five
- **THEN** the system rejects the move and the tree is unchanged

#### Scenario: Reject a foreign parent
- **WHEN** an item is assigned a parent owned by another Menu
- **THEN** the system rejects the parent assignment

#### Scenario: Edit save keeps the current position
- **WHEN** an editor opens an item's edit form, another editor reorders that item under a different parent, and the first editor then saves the form
- **THEN** the item keeps the parent and position set by the reorder, and the edited fields are saved

#### Scenario: Item created during a reorder
- **WHEN** an item is added to the Menu after a reorder request was prepared but before it is applied
- **THEN** the reorder is rejected because it does not list every item owned by the Menu, and no item is silently re-parented

### Requirement: Menu item structure is shared across locales
The system SHALL share MenuItem ownership, hierarchy, order, destination type, entity selection, target behavior, and icon across locales while translating Menu titles, MenuItem labels, and custom URLs.

#### Scenario: Translate a menu item
- **WHEN** an editor changes a MenuItem label or custom URL in one locale
- **THEN** the system preserves the item's hierarchy, order, destination type, entity, target behavior, and icon in all locales

#### Scenario: Required fallback label
- **WHEN** an editor submits a MenuItem without a non-empty label in the application's fallback locale
- **THEN** the system rejects the item

### Requirement: Menu items have explicit destination states
Each MenuItem SHALL have exactly one destination state: `none`, `url`, or `entity`; the system SHALL retain only data applicable to the selected state.

#### Scenario: Save a grouping item
- **WHEN** an editor selects `none`
- **THEN** the system clears custom URL and entity values and saves a non-clickable item

#### Scenario: Save a custom URL item
- **WHEN** an editor selects `url` and supplies a valid custom URL
- **THEN** the system clears any entity selection and saves the translated custom URL

#### Scenario: Save an entity item
- **WHEN** an editor selects `entity` and chooses one registered entity through the content browser
- **THEN** the system clears custom URL values and saves that entity as the sole destination

#### Scenario: Missing destination data
- **WHEN** an editor submits `url` without a valid URL or `entity` without one registered entity
- **THEN** the system rejects the item

### Requirement: Menu item labels are independent
The system SHALL require a translated MenuItem label and SHALL keep it independent from the title of a selected entity.

#### Scenario: Entity title changes
- **WHEN** a selected entity's title changes after a MenuItem is saved
- **THEN** the MenuItem label remains unchanged

#### Scenario: Select an entity
- **WHEN** an editor selects an entity for an item with an existing label
- **THEN** the system preserves the editor-authored label

### Requirement: Custom URLs are protocol-restricted
The system SHALL accept relative paths, query strings on paths, fragments, HTTP URLs, HTTPS URLs, `mailto:` URLs, and `tel:` URLs, and SHALL reject unsafe or unsupported schemes.

#### Scenario: Save an allowed URL
- **WHEN** an editor submits an allowed custom URL with surrounding whitespace
- **THEN** the system trims and saves the URL without converting a relative URL to an absolute URL

#### Scenario: Reject an unsafe URL
- **WHEN** an editor submits a `javascript:`, `data:`, `vbscript:`, `file:`, protocol-relative, or otherwise unsupported URL
- **THEN** the system rejects the URL

### Requirement: Editors control new-tab behavior
The system SHALL let editors choose whether valid custom and entity links open in a new tab and SHALL ignore that choice when an item has no resolved link.

#### Scenario: Enable new tab
- **WHEN** an editor enables new-tab behavior for a valid custom or entity destination
- **THEN** the saved item records that behavior

#### Scenario: Non-clickable item
- **WHEN** a MenuItem has destination state `none`
- **THEN** new-tab behavior has no effect

### Requirement: Entity destinations use registered browser modules
The system SHALL allow exactly one entity to be selected through Twill's content browser and SHALL accept only polymorphic entity types present in the linkable-module registry. A stored destination whose type is no longer registered SHALL NOT prevent the MenuItem from being edited.

#### Scenario: Select a registered Page
- **WHEN** an editor browses entity destinations and selects a Page registered by the package
- **THEN** the system saves the Page's polymorphic identity as the MenuItem destination

#### Scenario: Future module opts in
- **WHEN** an application registers another linkable module
- **THEN** that module becomes available as an entity destination without changing the MenuItem schema

#### Scenario: Submit an unregistered type
- **WHEN** a request submits an entity type absent from the registry
- **THEN** the system rejects the destination

#### Scenario: Edit an item with a stale entity type
- **WHEN** an editor opens a MenuItem whose stored entity type is no longer registered or no longer exists
- **THEN** the edit form loads with an empty entity selection and the editor can choose a new destination or change the destination type

### Requirement: MenuItem deletion operates on subtrees
The system SHALL soft-delete and restore a MenuItem together with all of its descendants, and SHALL warn editors about affected descendants before deletion.

#### Scenario: Delete an item with descendants
- **WHEN** an editor confirms deletion of a MenuItem with descendants
- **THEN** the system soft-deletes the complete subtree without promoting descendants

#### Scenario: Restore a deleted subtree
- **WHEN** an editor restores the deleted root item
- **THEN** the system restores its deleted descendants in their prior hierarchy

### Requirement: Menu deletion preserves aggregate restoration
Soft-deleting a Menu SHALL make its complete aggregate unavailable without independently deleting its MenuItems, while permanently deleting a Menu SHALL permanently remove its MenuItems.

#### Scenario: Restore a menu
- **WHEN** an editor restores a soft-deleted Menu
- **THEN** its existing non-deleted item tree becomes available again when the Menu is published

#### Scenario: Permanently delete a menu
- **WHEN** an editor permanently deletes a Menu
- **THEN** the system permanently removes every MenuItem owned by that Menu

### Requirement: Published menus resolve by stable slug
The system SHALL resolve a published Menu by its stable slug and SHALL return no menu for a missing, unpublished, or soft-deleted Menu.

#### Scenario: Resolve a published menu
- **WHEN** site code requests the slug of a published Menu
- **THEN** the system returns that Menu's resolved tree

#### Scenario: Resolve an unavailable menu
- **WHEN** site code requests a missing, unpublished, or soft-deleted Menu slug
- **THEN** the system returns no resolved menu

### Requirement: Resolution returns immutable read models
The system SHALL return immutable menu and item read models containing only rendering data and SHALL NOT expose persistence models as the resolved result.

#### Scenario: Inspect a resolved menu
- **WHEN** site code receives a resolved Menu
- **THEN** it can read the Menu title, slug, and ordered root items without loading additional relations

#### Scenario: Inspect a resolved item
- **WHEN** site code receives a resolved MenuItem
- **THEN** it can read the label, resolved URL, new-tab attributes, optional icon key, and immutable child list

### Requirement: Resolved trees preserve scoped order and depth
The system SHALL return MenuItems in persisted sibling order, preserve parent-child structure, include no item from another Menu, and expose no hierarchy deeper than four levels.

#### Scenario: Resolve an ordered hierarchy
- **WHEN** a published Menu has a valid four-level item tree
- **THEN** the resolved tree preserves every item's scoped parent and sibling position

#### Scenario: Persisted data exceeds the depth invariant
- **WHEN** inconsistent persisted data contains descendants below level four
- **THEN** the resolver excludes the excess descendants and reports the invariant violation through application diagnostics

### Requirement: Resolution uses requested and fallback locales
The system SHALL resolve translations in the requested locale, default to the current application locale when none is supplied, and use `app.fallback_locale` for missing translated values.

#### Scenario: Requested translation exists
- **WHEN** the requested locale contains a non-empty translated value
- **THEN** the resolver uses that value

#### Scenario: Requested translation is absent
- **WHEN** a title, label, or custom URL is absent in the requested locale
- **THEN** the resolver uses the corresponding value from `app.fallback_locale`

### Requirement: Custom destinations resolve safely
The system SHALL expose a custom URL only when its resolved translated value satisfies the custom-URL allowlist.

#### Scenario: Resolve a valid custom URL
- **WHEN** a `url` item has an allowed URL in the resolved locale
- **THEN** the read model exposes that URL

#### Scenario: Resolve an invalid stored custom URL
- **WHEN** a `url` item contains an unsafe or unsupported stored URL
- **THEN** the read model exposes no URL and the resolver reports the invalid destination through application diagnostics

### Requirement: Entity destinations resolve through their polymorphic target
The system SHALL resolve an `entity` destination only when its polymorphic target type remains registered, the target is available, and the target produces a usable localized URL.

#### Scenario: Resolve an available entity
- **WHEN** an entity item targets an available registered model with a usable URL
- **THEN** the read model exposes the target's localized URL

#### Scenario: Entity is unavailable
- **WHEN** the target is missing, soft-deleted, unpublished, unregistered, or cannot produce a usable URL
- **THEN** the read model exposes no URL, preserves the item and its children, and the resolver reports the unavailable destination through application diagnostics

#### Scenario: Entity returns a placeholder
- **WHEN** an entity target resolves to an empty URL or `#`
- **THEN** the resolver treats the destination as unavailable

### Requirement: Link attributes are safe and explicit
The system SHALL expose new-tab attributes only for resolved links and SHALL include `noopener noreferrer` whenever a link opens in a new tab.

#### Scenario: Resolve a new-tab link
- **WHEN** a valid custom or entity destination is configured to open in a new tab
- **THEN** its read model exposes target `_blank` and relationship `noopener noreferrer`

#### Scenario: Resolve a same-tab link
- **WHEN** a valid destination is not configured to open in a new tab
- **THEN** its read model exposes no forced target or relationship

#### Scenario: Resolve a non-clickable item
- **WHEN** an item has no resolved URL
- **THEN** its read model exposes no target or relationship attributes

### Requirement: Resolution is memoized within one request
The system SHALL reuse a resolved result for repeated requests for the same slug and requested locale within one application request and SHALL NOT persist that result across requests.

#### Scenario: Repeated resolution
- **WHEN** site code resolves the same slug and locale more than once in one request
- **THEN** the resolver returns the memoized result without repeating persistence or destination resolution work

#### Scenario: Subsequent application request
- **WHEN** the same Menu is resolved in a later application request
- **THEN** the resolver builds a fresh result reflecting current Menu, MenuItem, translation, and entity state

### Requirement: Site templates control menu markup
The system SHALL provide resolved data without imposing navigation, list, responsive, or interaction markup on site templates.

#### Scenario: Render a menu
- **WHEN** a site template consumes a resolved Menu
- **THEN** the template can choose its own elements and layout while using the prepared labels, links, attributes, icons, and children
