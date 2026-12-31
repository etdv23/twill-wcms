# gradient-color-group Specification

## Purpose

Provide reusable authoring and normalization for small ordered color groups that consuming blocks can render as predictable, CSS-safe linear gradients.

## Requirements

### Requirement: Blocks can provide a reusable gradient color group
The system SHALL provide a reusable Gradient colors group that consuming blocks can include under a collision-safe field name and label. The group SHALL use shared, ordered color values and SHALL allow editors to add, remove, and reorder colors.

#### Scenario: Include gradient colors in a block
- **WHEN** a supported block includes a Gradient colors group
- **THEN** editors can manage its colors without affecting a differently named group

#### Scenario: Reorder gradient colors
- **WHEN** an editor changes the order of saved colors
- **THEN** public gradient output uses the new order

### Requirement: A gradient contains two to four colors
The system SHALL treat two, three, or four valid colors as a renderable gradient and SHALL prevent editors from adding more than four items. Fewer than two valid colors SHALL not produce a gradient.

#### Scenario: Save the minimum color count
- **WHEN** an editor supplies two valid colors
- **THEN** the group produces a valid two-color gradient

#### Scenario: Save the maximum color count
- **WHEN** an editor supplies four valid colors
- **THEN** the group produces a valid four-color gradient and no fifth item can be added

#### Scenario: Insufficient valid colors
- **WHEN** fewer than two stored items contain valid colors
- **THEN** the group produces no gradient and the consuming block uses its defined background fallback

### Requirement: Gradient colors use validated hexadecimal values
Each item SHALL accept a six-digit hexadecimal color in `#RRGGBB` form. Public output SHALL normalize valid values and exclude missing or malformed values rather than inserting unchecked text into CSS.

#### Scenario: Normalize valid colors
- **WHEN** stored items contain valid six-digit hexadecimal colors
- **THEN** public output uses normalized hexadecimal values in saved order

#### Scenario: Exclude a malformed color
- **WHEN** a stored item contains CSS syntax, an unsupported color form, or another malformed value
- **THEN** that item is excluded before gradient validity is evaluated

### Requirement: Gradient stops are distributed evenly
The system SHALL distribute valid colors evenly from the start to the end of the gradient. Editors SHALL not need to enter stop percentages.

#### Scenario: Render three colors
- **WHEN** a valid group contains three ordered colors
- **THEN** the resulting stops are positioned at the start, midpoint, and end

#### Scenario: Render four colors
- **WHEN** a valid group contains four ordered colors
- **THEN** the resulting stops are evenly distributed from start to end

### Requirement: Gradient direction uses supported choices
Consuming blocks SHALL be able to offer Top to bottom, Left to right, and the two diagonal directions. Missing or unsupported direction values SHALL fall back to Top to bottom and SHALL not be emitted directly into CSS.

#### Scenario: Select a supported direction
- **WHEN** an editor selects a supported gradient direction
- **THEN** the gradient follows that direction with the saved color order

#### Scenario: Unsupported gradient direction
- **WHEN** a stored direction is missing or unsupported
- **THEN** the gradient renders from top to bottom

### Requirement: Gradient output is CSS-safe and reusable
The capability SHALL provide normalized gradient output without requiring runtime-generated utility class names. A consuming block SHALL receive either a complete valid gradient value or no gradient value.

#### Scenario: Produce a valid gradient
- **WHEN** the group has a supported direction and two to four valid colors
- **THEN** the consuming block receives one complete linear-gradient value containing only normalized direction, colors, and stops

#### Scenario: Reject invalid gradient data
- **WHEN** the stored group cannot form a valid gradient
- **THEN** the consuming block receives no partial or malformed gradient value
