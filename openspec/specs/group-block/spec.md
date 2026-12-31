# group-block Specification

## Purpose

Define how editors compose nested Group content and control its responsive layout, spacing, background, theme, and safe public rendering.

## Requirements

### Requirement: Editors can compose and arrange Group content
The system SHALL provide a Group block containing nested block content, with Stacked and Row layout choices. Row layout SHALL additionally support a configurable gap and horizontal distribution from the package's supported values. The gap the form shows for a block without a saved gap SHALL be the same gap the public output applies.

#### Scenario: Render stacked content
- **WHEN** an editor selects the Stacked layout
- **THEN** the Group renders its nested items vertically and does not apply row-only distribution controls

#### Scenario: Render row content
- **WHEN** an editor selects the Row layout with supported gap and distribution values
- **THEN** the Group renders its nested items in a wrapping row from the package's multi-column breakpoint with the selected gap and distribution

#### Scenario: Render malformed layout settings
- **WHEN** a saved Group contains missing, unsupported, or non-string (for example array) layout, gap, or distribution values
- **THEN** it renders nested content using deterministic safe layout defaults without raising an error

#### Scenario: Reject unsupported layout input
- **WHEN** an editor request submits a layout, gap, or distribution value outside the supported choices
- **THEN** the save is rejected with a validation message for that field

#### Scenario: Default gap round-trips unchanged
- **WHEN** a Row Group without a saved gap is rendered, then opened and saved without changes
- **THEN** the rendered gap is identical before and after the save

### Requirement: Editors can configure Group per-side spacing
The system SHALL provide independent Top, Right, Bottom, and Left controls for both padding and margin using the package's supported spacing scale and responsive shared spacing layout. New, missing, or malformed values SHALL default padding to zero and margin to `Auto` on each side.

#### Scenario: Apply per-side padding
- **WHEN** an editor saves supported Top, Right, Bottom, and Left padding and margin values
- **THEN** the public Group applies each selected value to the corresponding side and spacing family

#### Scenario: Ignore replaced aggregate spacing
- **WHEN** a saved Group contains legacy aggregate `margin` or `padding` values without the per-side values
- **THEN** those legacy values do not affect public rendering and per-side padding uses zero and margin `Auto`

#### Scenario: Handle malformed per-side padding
- **WHEN** one or more saved per-side padding or margin values are unsupported
- **THEN** each unsupported value uses its default without changing valid values

### Requirement: Editors can choose one Group background mode
The system SHALL offer mutually exclusive None, Solid color, Gradient, and Background image modes with the same supported values and defaults as Banner. Mode-specific input SHALL be retained while editing, and only the selected valid mode SHALL affect public rendering.

#### Scenario: Render a solid background
- **WHEN** an editor selects Solid color and supplies a valid supported color
- **THEN** the public Group uses that color as its background

#### Scenario: Render a gradient background
- **WHEN** an editor selects Gradient and supplies a valid gradient color group and direction
- **THEN** the public Group renders the resulting linear gradient

#### Scenario: Render a background image
- **WHEN** an editor selects Background image and supplies media for the active locale
- **THEN** the public Group renders the image as a covering decorative background with the same overlay treatment as Banner

#### Scenario: Select an incomplete background
- **WHEN** the selected background mode lacks valid input or contains unsupported values
- **THEN** the Group renders without a background rather than emitting an invalid style

### Requirement: Editors can select the Group text theme
The system SHALL offer Dark and Light text themes as shared Group presentation settings and SHALL default missing or unsupported values to Dark.

#### Scenario: Select the light theme
- **WHEN** an editor selects the Light text theme
- **THEN** the Group establishes the package's light foreground treatment for its nested content

#### Scenario: Use the default theme
- **WHEN** the saved text theme is missing or unsupported
- **THEN** the Group establishes the package's Dark text treatment

### Requirement: Group output is semantic and safely normalized
The public Group SHALL retain its valid anchor and additional classes, render nested content once, treat background images as decorative, and map controlled settings through supported values without emitting unchecked class or style fragments.

#### Scenario: Render a configured Group
- **WHEN** a Group has nested content and valid layout, spacing, background, theme, anchor, and additional-class settings
- **THEN** it emits one Group container containing the nested content with the corresponding normalized presentation

#### Scenario: Render unsafe settings
- **WHEN** a saved Group contains unsafe anchor, class, background, or presentation values
- **THEN** unsafe values are omitted or replaced by deterministic defaults while nested content remains renderable

### Requirement: Editors can configure a Group border
The Group SHALL offer the package's shared border settings in a Border tab placed after Background. It SHALL render the selected border and radius on its outer public container, together with its background, spacing, and theme.

#### Scenario: Render a bordered Group
- **WHEN** an editor saves a Group with a supported border style, width, radius, and color
- **THEN** the public Group container shows that border and radius, and its nested content and background render inside it

#### Scenario: Render an existing Group without border values
- **WHEN** a Group saved before border settings existed is rendered
- **THEN** its public output has no border and square corners, and is otherwise unchanged

### Requirement: Group never contains a Grid
The Group block picker SHALL NOT offer Group, Grid or Grid column, wherever the Group itself is placed, so no Grid can be composed inside a Group at any depth.

#### Scenario: Open the picker of a top-level Group
- **WHEN** an editor opens the block picker inside a Group on a Page or in a Post's after-content area
- **THEN** Group, Grid and Grid column are not offered

#### Scenario: Open the picker of a Group inside a Grid column
- **WHEN** an editor opens the block picker of a Group nested in a Grid column
- **THEN** Group, Grid and Grid column are not offered

#### Scenario: Move a Grid into a Group
- **WHEN** an editor tries to move an existing Grid into a Group in the block editor
- **THEN** the Grid stays where it was
