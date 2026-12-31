# banner-hero-block Specification

## Purpose

Provide editors with one accessible, responsive block for compact banners and prominent hero sections while keeping content, imagery, backgrounds, and presentation controls coherent.

## Requirements

### Requirement: Editors can author banner content
The system SHALL provide one Banner block with optional translated surtitle, title, subtitle, description, side image, and button group content. New blocks SHALL begin with empty content, and the description SHALL support formatted text.

#### Scenario: Create a text banner
- **WHEN** an editor adds a Banner block and enters translated text
- **THEN** the saved block retains each text value independently for the active locale

#### Scenario: Create a hero without a side image
- **WHEN** an editor selects the Hero preset and leaves the side image empty
- **THEN** the block remains valid and renders its available content without an empty image region

#### Scenario: Localize banner content
- **WHEN** an editor saves different text and media for two locales
- **THEN** each locale renders its own translated banner content and media while shared presentation settings remain unchanged

### Requirement: Editors can choose banner or hero presentation
The system SHALL offer Banner and Hero size presets, Left, Center, and Right content alignment, and Left or Right side-image placement. The Banner preset SHALL be content-sized, while the Hero preset SHALL provide a larger introductory treatment.

#### Scenario: Render a compact banner
- **WHEN** an editor selects the Banner preset
- **THEN** the public section uses the compact content-sized presentation

#### Scenario: Render a hero
- **WHEN** an editor selects the Hero preset
- **THEN** the public section uses the larger hero presentation

#### Scenario: Position a side image
- **WHEN** an editor selects a side image and chooses Left or Right placement
- **THEN** the image appears on that side of the text at the package's multi-column breakpoint

#### Scenario: Ignore image placement without an image
- **WHEN** an image placement is saved but the active locale has no side image
- **THEN** the content uses the available section width and no empty image column is emitted

### Requirement: Banner content adapts to narrow viewports
The public section SHALL stack text and a side image into one column on narrow viewports, prevent button overflow, and preserve readable spacing. Desktop image placement SHALL not cause horizontal overflow on smaller screens.

#### Scenario: View a banner on a narrow viewport
- **WHEN** a banner with a side image and multiple buttons is displayed below the package's multi-column breakpoint
- **THEN** its content stacks into one column and its buttons wrap within the available width

### Requirement: Editors can choose one background mode
The system SHALL offer mutually exclusive None, Solid color, Gradient, and Background image modes. It SHALL show controls relevant to the selected mode and preserve editor input when switching modes before saving.

#### Scenario: Choose a solid background
- **WHEN** an editor selects Solid color and supplies a valid color
- **THEN** the public section uses that color as its background

#### Scenario: Choose a gradient background
- **WHEN** an editor selects Gradient and supplies a valid gradient color group and direction
- **THEN** the public section renders the resulting linear gradient

#### Scenario: Choose a background image
- **WHEN** an editor selects Background image and supplies media for the active locale
- **THEN** the public section renders that image as a covering decorative background

#### Scenario: Switch background modes
- **WHEN** an editor changes from one background mode to another and saves
- **THEN** only the selected mode affects public rendering

### Requirement: Background and foreground images remain distinct
The system SHALL store the side image and background image as separate translated media roles. The side image SHALL render as content with its media alternative text, while the background image SHALL render decoratively and SHALL not duplicate accessible image content.

#### Scenario: Use both image roles
- **WHEN** an editor selects both a side image and a background image
- **THEN** the side image participates in content layout and the background image covers the section without being announced as a second content image

### Requirement: Editors explicitly select the text theme
The system SHALL offer Light and Dark text themes as shared presentation settings and SHALL default new and malformed values to Dark. The selected theme SHALL consistently style banner text and the reusable button group.

#### Scenario: Select light text
- **WHEN** an editor selects the Light text theme
- **THEN** the banner text and compatible button treatments use the light-on-dark presentation

#### Scenario: Missing text theme
- **WHEN** a block has no text theme or an unsupported stored value
- **THEN** it uses the Dark text theme

### Requirement: Editors can configure spacing and advanced attributes
The system SHALL provide supported independent Top, Right, Bottom, and Left controls for both padding and margin, plus shared Anchor, Additional HTML classes, and Heading level settings. Heading level SHALL allow only `h1`, `h2`, or `h3` and SHALL default invalid or missing values to `h2`.

#### Scenario: Render advanced settings
- **WHEN** an editor supplies a valid anchor, additional classes, heading level, per-side padding, and per-side margin
- **THEN** the section receives the anchor and classes, the title uses the selected heading element, and all supported spacing applies to the section

#### Scenario: Render without a title
- **WHEN** the title is empty for the active locale
- **THEN** no empty heading element is emitted regardless of the heading-level setting

#### Scenario: Handle malformed advanced settings
- **WHEN** stored anchor, heading, class, padding, or margin values are unsupported or unsafe
- **THEN** unsafe values are not emitted and each controlled setting uses its deterministic fallback without affecting valid settings

### Requirement: Banner output is semantic and safely normalized
The public block SHALL render a semantic section, escape plain text and attributes, allow only intended formatted description output, and map finite presentation choices through supported values. A block with no renderable localized content or background SHALL not emit an empty public section.

#### Scenario: Render mixed content
- **WHEN** a banner contains plain-text headings, formatted description content, media, and buttons
- **THEN** it emits one semantic section with escaped text and attributes, intended formatted description markup, and normalized presentation values

#### Scenario: Render an empty block
- **WHEN** the active locale has no renderable text, media, buttons, or valid background
- **THEN** the public output contains no empty banner section

#### Scenario: Render legacy or malformed values
- **WHEN** a saved Banner block is missing new settings or contains unsupported presentation values
- **THEN** it renders available content using safe deterministic defaults and emits no unchecked class or style fragments

### Requirement: Editors can configure a Banner border
The Banner SHALL offer the package's shared border settings in a Border tab placed after Background. It SHALL render the selected border and radius on its public section for both the Banner and Hero presets. Border settings alone SHALL not cause an otherwise empty Banner to render.

#### Scenario: Render a bordered hero
- **WHEN** an editor saves a Hero-preset Banner with content and a supported border style, width, radius, and color
- **THEN** the public section shows that border and radius around the hero content and background

#### Scenario: Border on an empty Banner
- **WHEN** a Banner has no renderable localized content and no background, but has a border configured
- **THEN** no public section is emitted

#### Scenario: Render an existing Banner without border values
- **WHEN** a Banner saved before border settings existed is rendered
- **THEN** its public output has no border and square corners, and is otherwise unchanged
