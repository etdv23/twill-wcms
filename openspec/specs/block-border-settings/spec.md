# block-border-settings Specification

## Purpose

Give editors one consistent, safely validated set of border controls (style, width, radius, and color) that any block offering border settings presents and renders the same way.

## Requirements

### Requirement: Editors can configure a block border
A block offering border settings SHALL show a Border tab in its Block settings with Style, Width, Radius, and Color controls. These settings SHALL be shared across locales and stored under the block's own field-name prefix, so two different blocks never share border values.

#### Scenario: Open the Border tab
- **WHEN** an editor opens Block settings on a block that offers border settings
- **THEN** a Border tab presents Style and Radius controls, plus Width and Color controls that depend on Style

#### Scenario: Edit in another locale
- **WHEN** an editor changes border settings while editing one locale and switches locale
- **THEN** the same border settings apply in every locale

### Requirement: Border options and defaults
Style SHALL offer None, Solid, Dashed, Dotted, and Double, defaulting to None. Width SHALL offer 1px, 2px, 4px, and 8px, defaulting to 1px. Radius SHALL offer None, XS, SM, MD, LG, XL, 2XL, and 3XL, defaulting to None. Color SHALL be an optional six-digit hex value with no default.

#### Scenario: Create a new block
- **WHEN** an editor adds a new block that offers border settings
- **THEN** Style is None, Width is 1px, Radius is None, and Color is empty

#### Scenario: Validate supported values
- **WHEN** an editor saves a border style, width, or radius outside the offered options, or a color that is not a six-digit hex value
- **THEN** the save is rejected for that field

### Requirement: Width and Color depend on Style
The Width and Color controls SHALL be visible only while Style is not None. Values entered in hidden controls SHALL be kept while editing, and SHALL not affect public rendering while Style is None.

#### Scenario: Select a visible style
- **WHEN** an editor changes Style from None to Dashed
- **THEN** the Width and Color controls appear

#### Scenario: Switch back to None
- **WHEN** an editor sets a width and color, changes Style to None, then back to Solid before saving
- **THEN** the previously entered width and color are still present

### Requirement: Public border rendering
When Style is not None, the block's outer public element SHALL render a border on all four sides with the selected style and width. When a valid color is selected, the border SHALL use that color; otherwise it SHALL use the block's current text color. When Style is None, no border SHALL render.

#### Scenario: Render a colored border
- **WHEN** a block is saved with Style Dashed, Width 2px, and Color `#1E40AF`
- **THEN** its outer element shows a 2px dashed border in `#1E40AF` on all sides

#### Scenario: Render a border without a color
- **WHEN** a block is saved with Style Solid and an empty color
- **THEN** its outer element shows a solid border in the block's text color, following the Dark or Light text theme

#### Scenario: Render with Style None
- **WHEN** a block is saved with Style None and a width and color set
- **THEN** no border renders and no border color is emitted

### Requirement: Radius applies independently of the border
The selected Radius SHALL round all corners of the block's outer public element whether or not a border is drawn. Any block background SHALL be clipped to the rounded corners.

#### Scenario: Rounded block without a border
- **WHEN** a block with a solid background is saved with Style None and Radius LG
- **THEN** the block renders with large rounded corners, and its background does not extend beyond them

### Requirement: Border output is safely normalized
Missing, legacy, or malformed border values SHALL each fall back to their own default without affecting other valid border values. Controlled border settings SHALL never emit unchecked class names or style fragments.

#### Scenario: Render content saved before border settings existed
- **WHEN** a block has no stored border values
- **THEN** it renders with no border and square corners, the same as before border settings existed

#### Scenario: Render malformed values
- **WHEN** a stored border has Style Solid, an unsupported width, an unsupported radius, and a color containing unsafe characters
- **THEN** a 1px solid border renders in the block's text color with square corners, and no color style is emitted

#### Scenario: Render an unsupported style
- **WHEN** a stored border has an unsupported style together with a valid width and color
- **THEN** the style falls back to None and no border or border color is emitted
