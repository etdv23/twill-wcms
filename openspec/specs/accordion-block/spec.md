# accordion-block Specification

## Purpose

Let editors organize reusable content into titled panels that frontends can render with their own accordion component.

## Requirements

### Requirement: Ordered accordion items
An Accordion SHALL use Twill's native repeater and support up to 12 reorderable items while editing. The editor SHALL offer Accordion Item only inside an Accordion. Drafts MAY temporarily contain no items, while publication SHALL require 1–12 items.

#### Scenario: Item count boundaries
- **WHEN** an editor adds or removes native repeater rows
- **THEN** Twill permits the twelfth, prevents a thirteenth, and permits an empty incomplete draft; publication with zero items and any save with thirteen items are rejected.

#### Scenario: Move an item
- **WHEN** an editor moves the last item first and saves and reopens the page
- **THEN** its title and entire body appear together in the first position.

### Requirement: Localized item fields
Each item SHALL own a translated plain-text title and one translated enhanced Rich Text content field. The item SHALL NOT expose a nested block editor.

#### Scenario: Localized item content
- **WHEN** an editor saves different enhanced Rich Text content for two locales and reorders the item
- **THEN** its title and content retain their locale values and move together.

#### Scenario: No nested content
- **WHEN** an editor opens an Accordion Item
- **THEN** it offers the enhanced Rich Text field directly and no child block picker.

### Requirement: Publication validates item completeness
Drafts SHALL permit missing titles and empty content. Publishing SHALL require every item to have a nonblank title and nonblank enhanced Rich Text content for each locale being published. Validation SHALL identify the failing item and field and leave the previous publication unchanged.

#### Scenario: Incomplete draft
- **WHEN** an editor saves and reopens a draft containing an untitled item with empty enhanced Rich Text content
- **THEN** the draft retains that item.

#### Scenario: Reject incomplete publication
- **WHEN** an item has a whitespace-only title or content with no readable text, and publication is requested
- **THEN** publication fails and the editor can identify the item and whether to fix its title or its body.

#### Scenario: Rich content is sufficient
- **WHEN** every item has a nonblank title and enhanced Rich Text containing readable text in every published locale
- **THEN** the accordion passes its publication checks without nested blocks.

### Requirement: Parent settings
The Accordion SHALL follow Banner's settings layout, with Spacing and Advanced tabs whose parent settings are shared across locales.

#### Scenario: Save parent settings
- **WHEN** an editor changes per-side padding and margin, anchor and classes, checks the flag and saves
- **THEN** the settings survive reopening and switching locales, the reference wrapper reflects the spacing, anchor and classes, and no FAQ markup is generated.

#### Scenario: Choose an item heading level
- **WHEN** an editor selects H3 as the item heading level and saves
- **THEN** the selection survives reopening and every item heading in the reference markup is an `h3`

#### Scenario: Existing accordion without a heading level
- **WHEN** an accordion saved before the setting existed, or with an unsupported heading value, is rendered
- **THEN** item headings render as `h2`

#### Scenario: Unsafe anchor or classes
- **WHEN** a saved accordion has an anchor containing spaces or a non-string value, or classes containing unsupported characters
- **THEN** the invalid anchor is omitted, unsupported class fragments are dropped, and the accordion still renders

### Requirement: Renderer-independent content
Consumers SHALL be able to read ordered items, translated titles, translated enhanced Rich Text and parent settings without parsing demo HTML or loading demo JavaScript.

#### Scenario: Use a different frontend
- **WHEN** a consuming frontend reads an Accordion without the package demo assets
- **THEN** it can render the same titles and enhanced Rich Text in saved order and determine the FAQ flag without relying on stored collapse state or DOM identifiers.

### Requirement: Preview asset pipeline
Tailwind CSS and TW Elements SHALL be imported by the package's single shared preview JavaScript entry rather than a block-specific entry. The preview SHALL load that entry's compiled, published assets through Laravel's Vite manifest handling. Tailwind SHALL discover runtime classes by scanning their source files rather than an inline class list.

#### Scenario: Compiled preview assets
- **WHEN** a reviewer opens the preview for a page containing an Accordion
- **THEN** the page requests the published hashed stylesheet and module script, both load successfully, and the panels are styled and interactive.

#### Scenario: Repeatable build
- **WHEN** the package is built twice from unchanged sources
- **THEN** both builds emit identical assets and include the collapse classes that TW Elements applies at runtime.

### Requirement: Interactive package demo
The package demo SHALL use TW Elements Collapse to display one expandable panel per item, initially opening the first. Heading buttons SHALL be keyboard-operable, expose their expanded state and control only their associated panel. Element identifiers in the demo markup SHALL be derived from the saved block rather than generated randomly, so the same saved accordion renders identical markup on every request.

#### Scenario: Independent accordions
- **WHEN** two accordions have identical item titles and a reviewer activates the second heading of the first accordion by keyboard
- **THEN** its second panel opens in saved content order, its first closes, the buttons reflect the new states and the other accordion is unaffected.

#### Scenario: Stable markup across requests
- **WHEN** the same saved accordion is rendered twice in separate requests
- **THEN** both responses contain byte-identical accordion markup, including all element identifiers

#### Scenario: Unique identifiers on one page
- **WHEN** a page renders two accordions
- **THEN** no element identifier is shared between them

### Requirement: Accordion spacing settings
The Spacing tab SHALL expose independent Top, Right, Bottom and Left controls for both padding and margin in the package's responsive shared spacing layout. Every padding side SHALL default to zero and every margin side to `Auto`.

#### Scenario: Open spacing on a new accordion
- **WHEN** an editor adds an Accordion and opens its Spacing tab
- **THEN** four padding and four margin side controls are shown, with padding set to zero and margins to `Auto`

### Requirement: Accordion advanced settings
The Advanced tab SHALL expose Anchor, Additional HTML classes, Item heading level (H2, H3 or H4, default H2) and “Output FAQ schema” in a two-column grid. The checkbox SHALL default to off.

#### Scenario: Open advanced settings on a new accordion
- **WHEN** an editor adds an Accordion and opens its Advanced tab
- **THEN** the four controls are shown in a two-column grid, the heading level is H2 and the FAQ schema checkbox is off

### Requirement: FAQ schema flag emits no structured data
The “Output FAQ schema” flag SHALL persist when saved, and the package SHALL NOT emit FAQ structured data for it.

#### Scenario: Save with the FAQ flag checked
- **WHEN** an editor checks “Output FAQ schema”, saves and reopens the accordion
- **THEN** the checkbox is still checked and the rendered accordion contains no FAQ structured data

### Requirement: Accordion anchor and classes are normalized
The Accordion SHALL normalize its anchor and additional classes the same way Banner does before output.

#### Scenario: Valid anchor and classes
- **WHEN** a saved accordion has the anchor `help` and the classes `questions faq`
- **THEN** the accordion wrapper has `id="help"` and both classes
