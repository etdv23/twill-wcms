# button-group Specification

## Purpose

Support ordered, localized buttons through a reusable group shared by multiple blocks. The standalone Buttons Group block adds layout controls and checks button completeness when publishing.

## Requirements

### Requirement: Blocks can provide a reusable button group
The system SHALL provide a reusable Button group that consuming blocks can include under a collision-safe field name, label, and maximum item count. Each item SHALL provide a translated Label, a destination that is either a translated URL or selected content, and shared Style, Radius, Icon, Icon position and Open in new tab settings.

#### Scenario: Include a button group in a block
- **WHEN** a supported block includes a Button group with its own field name and limit
- **THEN** editors can add, remove, and reorder button items within that block without affecting another group

#### Scenario: Reach the configured limit
- **WHEN** a button group contains its configured maximum number of items
- **THEN** the editor prevents adding another item while preserving existing items

#### Scenario: Same button in Banner and Buttons Group
- **WHEN** an editor adds a button to a Banner and to a Buttons Group
- **THEN** both offer the same settings, and equal settings render the same button

### Requirement: Each button has an independent style
Each button item SHALL independently offer Filled, Outline, and Text styles. Changing one item's style SHALL not change another item's style, and an unsupported or missing style SHALL fall back to Outline. Buttons saved as Primary, Secondary, or Link SHALL keep their look as Filled, Outline, and Text. All styles SHALL have the same padding and border width, so that buttons with equal labels and icons have the same size.

#### Scenario: Mix button styles
- **WHEN** an editor creates Filled, Outline, and Text buttons in one group
- **THEN** each public link renders with its selected treatment in the saved order

#### Scenario: Unsupported button style
- **WHEN** a button has a missing or unsupported stored style
- **THEN** that button uses the Outline treatment without emitting the unsupported value

#### Scenario: Button saved before the styles were renamed
- **WHEN** an editor opens a Banner whose button was saved as Primary
- **THEN** its Style shows Filled, and the public button keeps its colours

#### Scenario: Same size in every style
- **WHEN** a Filled, an Outline and a Text button with equal labels are shown in separate blocks
- **THEN** they have the same width and height

### Requirement: Button labels and URLs are localized
The Label and free-form URL of each button SHALL be translated independently, while every other setting, including the selected content, SHALL remain shared across locales. The active locale SHALL render only items with both a non-empty localized label and a valid destination in that locale.

#### Scenario: Localize a button
- **WHEN** an editor saves different labels and URLs for two locales
- **THEN** each locale renders its own label and destination with the same style and target behavior

#### Scenario: Missing localized value
- **WHEN** a button lacks either a label or a destination for the active locale
- **THEN** that item is omitted without changing the order of remaining valid buttons

### Requirement: Button URLs use an explicit safe protocol policy
The public renderer SHALL accept relative paths, fragments, and `http`, `https`, `mailto`, and `tel` URLs. It SHALL omit links using unsafe or unsupported schemes, including `javascript` and `data`, rather than emitting their destinations.

#### Scenario: Render supported destinations
- **WHEN** buttons use a relative path, fragment, or supported URL scheme
- **THEN** each valid destination is emitted unchanged as an escaped link attribute

#### Scenario: Reject an unsafe destination
- **WHEN** a button URL uses an unsafe or unsupported scheme
- **THEN** that button is omitted from public output

### Requirement: New-tab buttons protect the opener
The system SHALL render items configured to open in a new tab with `target="_blank"` and `rel="noopener noreferrer"`. Items not configured for a new tab SHALL not receive the `_blank` target.

#### Scenario: Open in a new tab
- **WHEN** an editor enables Open in new tab for a valid button
- **THEN** its public link opens in a new tab without granting access to the originating window

#### Scenario: Open in the same context
- **WHEN** Open in new tab is disabled
- **THEN** the link has no `_blank` target

### Requirement: Button groups remain usable and accessible
The public group SHALL preserve editor order, wrap within its container, expose visible labels, and provide visible keyboard focus. It SHALL adapt its supported button treatments to the consuming block's Light or Dark text theme when one is supplied, and otherwise to the text theme of the block that contains it.

#### Scenario: Render several buttons
- **WHEN** a valid ordered group is rendered in constrained horizontal space
- **THEN** links remain in saved order, wrap without horizontal overflow, and remain keyboard focusable

#### Scenario: Render in a themed container
- **WHEN** a consuming block supplies a supported Light or Dark text theme
- **THEN** each button treatment uses the corresponding accessible theme variant

#### Scenario: Buttons Group in a Group with light text
- **WHEN** a Buttons Group is nested in a Group whose text theme is Light
- **THEN** its buttons use the light-on-dark treatments

#### Scenario: Buttons Group without a themed container
- **WHEN** a Buttons Group sits directly on a page or in a Grid column
- **THEN** its buttons use the dark-on-light treatments

#### Scenario: Render an empty button group
- **WHEN** a group contains no valid items for the active locale
- **THEN** no empty button-group wrapper is emitted

### Requirement: Button settings are compact
The form of each button SHALL always show Label, Destination, the field of the chosen destination, and Open in new tab, in that order. Style and Radius, and Icon and Icon position, SHALL be in tabs under a "Button settings" disclosure that is closed when the form opens.

#### Scenario: Open a button
- **WHEN** an editor opens a block with saved buttons
- **THEN** each button shows its label, destination and Open in new tab, and its "Button settings" is closed

#### Scenario: Edit collapsed settings
- **WHEN** an editor opens "Button settings", changes the style and the icon, closes it and saves
- **THEN** both changes are saved and shown when the form is reopened

### Requirement: Buttons can link to content
Each button SHALL offer a Destination of Custom URL (default) or Content. Content SHALL let editors browse and select one item from the modules registered as linkable, with Pages and Posts registered by default. The form SHALL show only the field of the chosen destination and SHALL keep the other field's value. Only the chosen destination SHALL affect validation and public output.

#### Scenario: Link to a Page
- **WHEN** an editor selects a Page as the content of a button, saves and reopens
- **THEN** the button still shows that Page with a link to its edit form, and the public button links to the Page

#### Scenario: Extended registry
- **WHEN** another module is registered as linkable for menus
- **THEN** its items can be selected for buttons without changing the button

#### Scenario: Switch destination
- **WHEN** an editor enters a URL, switches to Content and selects a Post, then switches back
- **THEN** the URL is still there, and the button links to it

#### Scenario: Button saved before destinations existed
- **WHEN** a Banner button was saved with only a URL
- **THEN** it opens with Custom URL and that URL, and its public link is unchanged

### Requirement: Content links follow the linked item
A content link SHALL use the linked item's public address in the current locale at the time the page is rendered. When the item is deleted, unpublished or not available in that locale, or its module is no longer registered, the button SHALL be omitted without an error.

#### Scenario: Slug changes
- **WHEN** the slug of a linked Page changes
- **THEN** the button links to the new address without editing the block

#### Scenario: Localized address
- **WHEN** a linked Post has different slugs in two locales
- **THEN** each locale's button links to its own address

#### Scenario: Linked item unavailable
- **WHEN** a linked Page is unpublished
- **THEN** the button is omitted, and it appears again once the Page is published

### Requirement: Each button has its own radius
Each button SHALL offer a Radius of None, XS, SM, MD, LG, XL, 2XL, 3XL or Full, independent of other buttons. New buttons, and buttons with a missing or unsupported value, SHALL use SM. The form SHALL show Radius only for the Filled and Outline styles.

#### Scenario: Pill button
- **WHEN** an editor sets Radius to Full on one of two buttons
- **THEN** that button has fully rounded ends and the other is unchanged

#### Scenario: Button saved before radius existed
- **WHEN** a saved Banner button has no radius
- **THEN** its corners look as they did before

### Requirement: Buttons can show an icon beside the label
Each button SHALL offer an optional icon from the registered icon collections and an Icon position of Left (default) or Right. The icon SHALL take the colour of the label, and SHALL be hidden from assistive technology. A button SHALL still need a label.

#### Scenario: Icon on the right
- **WHEN** an editor picks an arrow icon and sets Icon position to Right
- **THEN** the public button shows the label followed by the icon, and its accessible name is the label

#### Scenario: No icon
- **WHEN** a button has no icon
- **THEN** only the label is shown, with no space reserved for an icon

#### Scenario: Unknown icon submitted
- **WHEN** a request saves a button with an unregistered icon key or raw SVG markup
- **THEN** the save is rejected with a message, and the value is not stored

#### Scenario: Icon collection removed
- **WHEN** a saved button's icon is no longer registered
- **THEN** the button renders without an icon

### Requirement: Editors can compose a group of buttons
Buttons Group SHALL hold an ordered list of up to 6 buttons, which editors can add, edit, reorder and remove. Each button SHALL offer every setting of the package's shared button. The group SHALL be edited the same way whether it holds one button or several.

#### Scenario: Add several buttons
- **WHEN** an editor adds three buttons, moves the last one first, saves and reopens
- **THEN** the buttons are listed in the new order with their own settings

#### Scenario: Extend a single button
- **WHEN** an editor adds a second button to a saved group that has one
- **THEN** both are shown, and the first keeps its settings

#### Scenario: Reach the limit
- **WHEN** a group has 6 buttons
- **THEN** the editor offers no way to add another

#### Scenario: Submit too many buttons
- **WHEN** a crafted request saves a group with 7 buttons
- **THEN** the save is rejected with a message and the stored content is unchanged

### Requirement: Buttons Group is available where content is composed
Editors SHALL be able to add Buttons Group to a Page, a Group, a Grid column, and a Post's after-content area.

#### Scenario: Pick the block
- **WHEN** an editor opens the block picker on a Page, in a Group, in a Grid column or in a Post's after-content area
- **THEN** it offers Buttons Group

### Requirement: Editors can align the group
Buttons Group SHALL offer an Alignment setting with Left, Center and Right, defaulting to Left and shared across locales. A missing or unsupported value SHALL render as Left. The alignment SHALL also apply to buttons that wrap onto further lines.

#### Scenario: Centre a call to action
- **WHEN** an editor sets Alignment to Center on a group with one button
- **THEN** the button is centred in the width of the block

#### Scenario: Unsupported alignment
- **WHEN** a saved group has an unknown alignment value
- **THEN** its buttons are aligned left

### Requirement: A single button renders as a plain button
A group with one valid button SHALL look like that button alone, without a frame, background or gap added by the group.

#### Scenario: One button
- **WHEN** a page shows a group with one Filled button
- **THEN** visitors see only that button, in the same markup structure as a larger group

### Requirement: Publishing requires complete buttons
Publishing a Page or Post SHALL require every Buttons Group in it, at any nesting depth, to have at least one button. Each button SHALL have a label in every locale being published, and a destination: selected content, or a safe custom URL in each of those locales. A failed check SHALL name the missing field and leave the content and its publication state unchanged. Drafts SHALL be saved without this check.

#### Scenario: Save an incomplete draft
- **WHEN** an editor saves a draft whose group has a button with no label and no destination
- **THEN** the draft is saved and the button reopens with its other settings

#### Scenario: Publish without buttons
- **WHEN** an editor publishes a Page with an empty Buttons Group
- **THEN** publishing is rejected with a message, and the Page stays a draft

#### Scenario: Publish without a label
- **WHEN** an editor publishes a Page in two locales and a button has a label in only one
- **THEN** publishing is rejected with a message on the label field that names the other locale, whichever locale the editor is viewing

#### Scenario: Publish without a destination
- **WHEN** a button's destination is Custom URL with no URL, or Content with nothing selected
- **THEN** publishing is rejected with a message on that field

#### Scenario: Publish with an unsafe URL
- **WHEN** a button's custom URL is `javascript:alert(1)`
- **THEN** publishing is rejected with a message on the URL field

#### Scenario: Locale that is not published
- **WHEN** a button has no label in a locale that is not being published
- **THEN** the Page is published

#### Scenario: Linked content is a draft
- **WHEN** an editor publishes a Page whose button links to an unpublished Post
- **THEN** the Page is published

### Requirement: The publishing check covers every way to publish
The check for complete buttons SHALL apply when publishing from the form, when saving content that is already published, and to the listing's single and bulk publish actions.

#### Scenario: Publish from the listing
- **WHEN** an editor publishes a draft with an incomplete button from the listing, alone or in bulk
- **THEN** the action is rejected with a message, and no selected item is published

#### Scenario: Nested group
- **WHEN** the incomplete button is in a Buttons Group nested in a Group or a Grid column
- **THEN** publishing is rejected in the same way

#### Scenario: Edit published content
- **WHEN** an editor removes a button's label on a published Page and saves
- **THEN** the save is rejected and the published content is unchanged

### Requirement: Groups without a valid button render nothing
Buttons Group SHALL render only the buttons that are valid in the current locale. With none left, it SHALL render no markup and raise no error.

#### Scenario: One linked Page becomes unavailable
- **WHEN** a group has two buttons and the Page one of them links to is unpublished
- **THEN** only the other button is shown

#### Scenario: Nothing to show
- **WHEN** no button in the group is valid in the current locale
- **THEN** the page renders without the block

### Requirement: Buttons Group spacing and advanced settings
The form SHALL show a "Block settings" disclosure with a Layout tab holding Alignment, a Spacing tab holding the shared per-side controls, and an Advanced tab holding Anchor and Additional HTML classes. The settings SHALL be shared across locales. The public block SHALL omit an invalid anchor and drop unsupported class fragments.

#### Scenario: Save settings
- **WHEN** an editor sets padding, margin, the anchor `cta` and the class `featured`, saves and reopens
- **THEN** the values are still set, and the public wrapper has the matching spacing, `id="cta"` and the class

#### Scenario: Unsafe anchor or classes
- **WHEN** a saved group has an anchor containing spaces and classes with some unsupported characters
- **THEN** no `id` is emitted, the unsupported fragments are dropped, and the buttons still render
