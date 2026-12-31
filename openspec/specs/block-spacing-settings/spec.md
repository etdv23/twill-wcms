# block-spacing-settings Specification

## Purpose

Provide one consistent, responsive set of per-side padding and margin controls that supported blocks validate, store, and render safely.

## Requirements

### Requirement: Supported blocks expose per-side spacing
Banner, Group, Accordion, Image, Grid, Grid column, Gallery, Posts Archive, Buttons Group, and Embed SHALL each provide Top, Right, Bottom, and Left controls for both Padding and Margin. All spacing settings SHALL be shared across locales and stored independently under the block's own field-name prefix.

#### Scenario: Edit block spacing
- **WHEN** an editor opens the Spacing tab of any supported block
- **THEN** it contains four Padding controls followed by four Margin controls

#### Scenario: Switch locale
- **WHEN** an editor changes per-side spacing and switches locale
- **THEN** the same spacing values remain selected

### Requirement: Spacing uses the package scale
Each Padding and Margin control SHALL offer `0`, `2`, `4`, `6`, `8`, and `12`, corresponding to `0`, `0.5`, `1`, `1.5`, `2`, and `3` rem. Each Margin control SHALL also offer `Auto`, listed first. New Padding controls SHALL default to zero and new Margin controls to `Auto`. A numeric choice, including zero, SHALL persist its complete side-specific utility, and `Auto` SHALL persist as `auto`.

#### Scenario: Save independent padding and margin
- **WHEN** an editor selects different supported values for all eight controls and saves
- **THEN** each control reloads with its own value and the public wrapper applies each value to the matching side and spacing family

#### Scenario: Reset one value
- **WHEN** an editor resets one side to zero and saves
- **THEN** that side becomes zero without changing the other seven values

### Requirement: Spacing controls use a responsive two-row layout
The editor SHALL present Padding as the first spacing group and Margin as the second. Each heading SHALL sit close to its controls without the default Twill field top margin. Each group SHALL show two side controls per row on narrow panels and all four side controls on one row at the package's large admin breakpoint.

#### Scenario: Open spacing on a narrow panel
- **WHEN** the Spacing tab has less than the package's large admin width
- **THEN** each spacing group displays two controls per row

#### Scenario: Open spacing on a large panel
- **WHEN** the Spacing tab reaches the package's large admin width
- **THEN** all four Padding controls share one row and all four Margin controls share the following row

### Requirement: Public spacing is safely normalized
Each supported block SHALL apply valid per-side padding and margin to its outer public wrapper. Missing or unsupported values, including a utility for the wrong side or spacing family, SHALL independently render as zero padding or as an `Auto` margin without affecting valid values. An `Auto` margin SHALL render no class for its side, while a chosen zero SHALL render as zero.

#### Scenario: Render asymmetric spacing
- **WHEN** a supported block stores valid, unequal padding and margin values
- **THEN** its outer wrapper applies the corresponding value to every side and family

#### Scenario: Render malformed spacing
- **WHEN** one stored value is unsupported or belongs to another side or family
- **THEN** that value renders as zero padding or an `Auto` margin while the other valid values remain effective

#### Scenario: Render untouched margins
- **WHEN** a block's margins are missing or `Auto`
- **THEN** its wrapper has no per-side margin class

### Requirement: Blocks are centred in their container
Every block SHALL centre its outer public wrapper horizontally with `mx-auto` while its left or right margin is `Auto`, except a Grid column and a block nested in a Group, which are placed by their parent's layout. Rich text SHALL be centred only when it sits directly on the page. A left or right margin chosen by the editor, including zero, SHALL override the automatic margin on that side.

#### Scenario: Narrower block on a full-width page
- **WHEN** a block without chosen margins has the class `max-w-6xl` on a Full-width page
- **THEN** it is centred, with equal space on both sides

#### Scenario: Chosen side margin
- **WHEN** an editor sets a left margin of 12
- **THEN** the wrapper uses that left margin instead of the automatic one

#### Scenario: Chosen zero on both sides
- **WHEN** an editor sets the left and right margins to 0
- **THEN** the wrapper has zero side margins and no `mx-auto`

#### Scenario: Rich text on the page
- **WHEN** a Rich text block sits directly on a page wider than its text
- **THEN** it is centred

#### Scenario: Rich text in a Grid column
- **WHEN** a Rich text block sits in a Grid column wider than its text
- **THEN** it stays aligned to the start of the column

#### Scenario: Block in a Group
- **WHEN** a block is nested in a Group
- **THEN** it has no automatic margin, and the Group's layout and distribution apply

### Requirement: Grid aggregate spacing is retired
Grid SHALL use only its block-prefixed per-side spacing values. Legacy aggregate `margin` and `padding` values SHALL not affect the editor or public rendering, and no migration or compatibility fallback SHALL be applied.

#### Scenario: Render a legacy Grid
- **WHEN** a Grid stores only aggregate `margin` or `padding` values
- **THEN** all per-side padding renders as zero and all margins as `Auto`

#### Scenario: Reopen a legacy Grid
- **WHEN** an editor opens a Grid that stores aggregate spacing without per-side values
- **THEN** the Padding controls show zero, the Margin controls show `Auto`, and the aggregate controls are absent
