# grid-block Specification

## Purpose

Let editors compose responsive layouts with a Grid and its nested Grid columns. The Grid controls track counts and alignment; each column controls its span and nested content. Public output normalizes unsupported presentation values.

## Requirements

### Requirement: Grid layout settings fall back safely
The public Grid SHALL map its column, gap and alignment settings only through the package's supported values. A missing, unsupported or non-string saved value SHALL fall back to that setting's default without raising an error. Editor requests submitting a value outside the supported choices SHALL be rejected.

#### Scenario: Render malformed layout settings
- **WHEN** a saved Grid has an array, unknown or missing value for columns, gap or alignment
- **THEN** it renders its nested items with the default for each affected setting and no error

#### Scenario: Reject unsupported layout input
- **WHEN** an editor request submits an alignment, gap or column value outside the supported choices
- **THEN** the save is rejected with a validation message for that field

#### Scenario: Reject an out-of-range column count
- **WHEN** an editor request submits 0 or 13 columns for any breakpoint
- **THEN** the save is rejected with a validation message for that field

### Requirement: Grid anchor and classes are normalized
The public Grid SHALL emit its anchor and additional classes only after the same normalization Banner and Group apply: an invalid anchor SHALL be omitted and unsupported class fragments SHALL be dropped.

#### Scenario: Valid anchor and classes
- **WHEN** a Grid has the anchor `features` and classes `my-grid highlight`
- **THEN** the Grid container has `id="features"` and both classes

#### Scenario: Invalid anchor and classes
- **WHEN** a Grid has an anchor containing spaces or a non-string value and classes containing unsupported characters
- **THEN** no `id` attribute is emitted, unsupported class fragments are dropped, and the nested items still render

### Requirement: Grid form defaults match public output
The gap and other layout defaults shown in the Grid form for a block without saved values SHALL equal the values the public output applies to that block.

#### Scenario: Default gap round-trips unchanged
- **WHEN** a Grid without a saved gap is rendered, then opened and saved without changes
- **THEN** the rendered gap is identical before and after the save

### Requirement: Editors choose the column count per breakpoint
Grid SHALL provide separate Mobile, Tablet and Desktop column controls, each offering every whole number from 1 to 12. A Grid without saved column values SHALL use 1 column on mobile and 12 on tablet and desktop.

#### Scenario: Use a different count at each breakpoint
- **WHEN** an editor saves a Grid with 2 mobile, 6 tablet and 12 desktop columns
- **THEN** the public Grid has 2, 6 and 12 equal column tracks at those breakpoints

#### Scenario: Add a new Grid
- **WHEN** an editor adds a Grid and saves without changing its columns
- **THEN** the form shows 1, 12 and 12, and the public Grid has the same column counts

### Requirement: Grid contains only Grid columns
The Grid block picker SHALL offer only the Grid column block. No other block, including blocks registered later, SHALL be offered as a direct child of a Grid or be movable into that position.

#### Scenario: Open the Grid block picker
- **WHEN** an editor opens the block picker inside a Grid
- **THEN** Grid column is the only block offered

#### Scenario: Newly registered block
- **WHEN** the package or host registers an additional block type
- **THEN** the Grid block picker still offers only Grid column

#### Scenario: Render columns in order
- **WHEN** a Grid with several Grid columns is rendered
- **THEN** the columns are direct children of the Grid container in their saved order

### Requirement: Grid column is available only inside Grid
The package's block pickers SHALL offer Grid column only inside a Grid. It SHALL NOT be offered at the top level of Pages or Posts, inside a Group, or inside another Grid column.

#### Scenario: Open a top-level block picker
- **WHEN** an editor opens the block picker of a Page or of a Post's after-content area
- **THEN** Grid column is not offered

#### Scenario: Open a nested block picker
- **WHEN** an editor opens the block picker inside a Group or a Grid column
- **THEN** Grid column is not offered

### Requirement: Grid column nests other blocks
A Grid column SHALL accept any number of nested blocks of any available type except Grid and Grid column, and SHALL render them in their saved order.

#### Scenario: Open the Grid column block picker
- **WHEN** an editor opens the block picker inside a Grid column
- **THEN** it offers every available block except Grid and Grid column

#### Scenario: Render nested content
- **WHEN** a Grid column contains a Rich Text block followed by an Image block
- **THEN** both render inside that column in that order

#### Scenario: Render an empty column
- **WHEN** a Grid column has no nested blocks
- **THEN** it still renders and occupies its span, leaving an empty area in the Grid

### Requirement: Editors choose the column span per breakpoint
Grid column SHALL provide separate Mobile, Tablet and Desktop span controls, each offering every whole number from 1 to 12. A Grid column without saved spans SHALL use 1 on mobile and 12 on tablet and desktop, which fills one row of a Grid with default columns.

#### Scenario: Compose an uneven layout
- **WHEN** a Grid with 12 desktop columns contains two Grid columns with desktop spans 8 and 4
- **THEN** on desktop they share one row, occupying 8 and 4 column tracks

#### Scenario: Change span by breakpoint
- **WHEN** an editor saves a Grid column with spans 1, 6 and 4
- **THEN** the public column spans 1 track on mobile, 6 on tablet and 4 on desktop

#### Scenario: Add a new Grid column
- **WHEN** an editor adds a Grid column and saves without changing its spans
- **THEN** the form shows 1, 12 and 12, and the public column has the same spans

### Requirement: Span is independent of the Grid column count
The system SHALL save and render a supported span exactly as chosen, without comparing it to the column count of the containing Grid or adjusting it.

#### Scenario: Span exceeds the column count
- **WHEN** an editor saves a Grid column with desktop span 8 in a Grid with 4 desktop columns
- **THEN** the save succeeds without a warning and the public column has span 8

### Requirement: Editors can align a Grid column vertically
Grid column SHALL offer Inherit, Start, Center and Stretch vertical alignment, defaulting to Inherit. Inherit SHALL follow the containing Grid's vertical alignment, and any other choice SHALL override it for that column only.

#### Scenario: Inherit the Grid alignment
- **WHEN** a Grid is aligned to Center and a column uses Inherit
- **THEN** that column is centered vertically in its row

#### Scenario: Override the Grid alignment
- **WHEN** a Grid is aligned to Stretch and one of its columns selects Center
- **THEN** only that column is centered vertically, and the others stretch

### Requirement: Grid column settings are organized in tabs
Grid column SHALL show its nested content first, followed by a "Block settings" disclosure with Span, Layout, Spacing and Advanced tabs. All of these settings SHALL be shared across locales.

#### Scenario: Edit column settings
- **WHEN** an editor changes spans, alignment, spacing, anchor and classes across the tabs, then saves and reopens the form
- **THEN** every setting shows its saved value

### Requirement: Grid column output is safely normalized
The public Grid column SHALL map span and alignment only through supported values, using that setting's default for a missing, unsupported or non-string value. It SHALL omit an invalid anchor and drop unsupported class fragments. Editor requests submitting an unsupported span, alignment or spacing value SHALL be rejected.

#### Scenario: Render malformed settings
- **WHEN** a saved Grid column has an array, unknown or missing span or alignment
- **THEN** it renders its nested blocks with the default for each affected setting and no error

#### Scenario: Reject unsupported input
- **WHEN** an editor request submits a span of 0 or 13, or an unknown alignment
- **THEN** the save is rejected with a validation message for that field

#### Scenario: Normalize anchor and classes
- **WHEN** a saved Grid column has an anchor containing spaces and classes with some unsupported characters
- **THEN** no `id` attribute is emitted, the unsupported fragments are dropped, and valid classes remain
