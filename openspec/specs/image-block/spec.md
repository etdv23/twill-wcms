# image-block Specification

## Purpose

Allow editors to publish centered standalone images with optional rich-text captions, explicit dimensions, and independent per-side block padding through organized editor settings.

## Requirements

### Requirement: Image block provides caption and presentation controls
The Image block form SHALL retain media selection and provide an optional translated rich-text caption and independent optional positive integer pixel width and height inputs. It SHALL offer no position selector. New blocks SHALL have empty caption and dimensions.

#### Scenario: Create an image block
- **WHEN** an editor adds an Image block
- **THEN** media selection, a rich-text caption editor, dimensions, and per-side padding and margin controls are available, with no position selector, caption and dimensions empty, every padding side set to zero, and every margin side set to `Auto`

#### Scenario: Reopen saved settings
- **WHEN** an editor saves an image with a caption, width 320, and height 180 and reopens the block
- **THEN** the form retains those values, including caption formatting, and the selected media

#### Scenario: Localize a caption
- **WHEN** an editor saves different captions for two locales and switches between them
- **THEN** each locale retains its own caption, while width, height, per-side padding, and per-side margin remain shared block settings

### Requirement: Caption determines semantic image markup
The public block SHALL retain an outer `div` with its existing `wcms-block`, `block-image`, and `twill-block-image` classes. With selected media and a caption containing readable text it SHALL contain a `figure` with the `img` followed by a `figcaption` containing the caption's rich-text HTML. With a caption that has no readable text it SHALL contain the `img` without a figure. The image source and alternative text SHALL continue to come from the selected media.

#### Scenario: Render a captioned image
- **WHEN** a block with selected media and caption text is rendered
- **THEN** its outer div contains a figure with exactly one image followed by one figcaption containing the caption

#### Scenario: Render without a caption
- **WHEN** a block with selected media has a missing, empty, whitespace-only, or markup-only caption such as `<p></p>` or `<p> </p>`
- **THEN** its outer div contains the image directly and contains neither figure nor figcaption

#### Scenario: Caption contains markup characters
- **WHEN** a caption saved in the rich-text editor contains formatting such as `<strong>Example</strong>` or a link
- **THEN** the figcaption renders that formatting as HTML elements rather than literal text

#### Scenario: Caption is the text "0"
- **WHEN** a block with selected media has the caption `0`
- **THEN** the caption is treated as readable text and rendered in a figcaption with the same image spacing as any other caption

#### Scenario: No selected media
- **WHEN** a block has no selected media, even if caption or presentation settings exist
- **THEN** the outer div remains and no image, figure, or figcaption is emitted

### Requirement: Image dimensions apply independently
Each valid explicit dimension SHALL be applied to the rendered `img` in pixels. An unset dimension SHALL remain automatic; setting both SHALL apply both even if the aspect ratio changes. Clearing a dimension SHALL remove only that explicit dimension. Invalid saved dimensions SHALL be ignored rather than emitted into markup or styles.

#### Scenario: Set width only
- **WHEN** width is 320 and height is unset
- **THEN** the image has an explicit width of 320 pixels and automatic height

#### Scenario: Set height only
- **WHEN** height is 180 and width is unset
- **THEN** the image has an explicit height of 180 pixels and automatic width

#### Scenario: Set both dimensions
- **WHEN** width is 320 and height is 180
- **THEN** both dimensions apply to the image with or without a caption

#### Scenario: Clear dimensions
- **WHEN** an editor clears width and saves a block that has both dimensions set
- **THEN** width becomes automatic and the saved height remains applied

#### Scenario: Ignore malformed dimensions
- **WHEN** a saved dimension is zero, negative, fractional, nonnumeric, or includes CSS units or expressions
- **THEN** that dimension is omitted from rendered sizing while any valid other dimension is retained

### Requirement: Image unit is always centered
The outer block SHALL occupy the full parent width. The image and any containing figure SHALL be horizontally centered within its padded content area without floating. Previously saved position values SHALL be ignored. The wrapper SHALL enclose the image unit and following blocks SHALL begin below it.

#### Scenario: Center either markup variant
- **WHEN** a captioned or uncaptioned image is rendered
- **THEN** the image unit is horizontally centered inside the outer div without a float

#### Scenario: Render previously positioned content
- **WHEN** a captioned or uncaptioned image has a saved Float left or Float right position
- **THEN** the image unit renders centered without a float and the outer div encloses its full height, including any caption
- **AND** a subsequent block begins below the image unit rather than wrapping alongside it

#### Scenario: Render legacy content
- **WHEN** a saved block contains selected media but none of the new settings
- **THEN** it renders the same image source and alternative text inside the existing div classes, centered, without figure, caption, or explicit dimensions, and with zero padding on each side

#### Scenario: Unsupported position
- **WHEN** a saved position contains an unsupported value
- **THEN** the image unit renders centered without emitting the unsupported value into styles

### Requirement: Image settings are organized in tabs
The editor SHALL keep media selection and caption above a collapsible Block settings section. That section SHALL offer Layout and Spacing tabs, with dimensions in Layout and the shared per-side Padding and Margin groups in Spacing.

#### Scenario: Navigate image settings
- **WHEN** an editor expands Block settings and switches between Layout and Spacing
- **THEN** the corresponding controls are shown and switching tabs retains entered values

### Requirement: Block padding is independently editable per side
The Image block SHALL provide Top, Right, Bottom, and Left selectors for both padding and margin, each labelled `0`, `2`, `4`, `6`, `8`, and `12`, equivalent to `0`, `0.5`, `1`, `1.5`, `2`, and `3` rem. Margin selectors SHALL also offer `Auto`. Each numeric choice SHALL persist its complete side-specific utility. Padding SHALL default to zero and margin to `Auto`, and each value SHALL persist independently as a shared block setting.

#### Scenario: Save independent spacing
- **WHEN** an editor selects different values for every padding and margin side, saves, and reopens the block
- **THEN** each selector retains its own value, including after switching locales

#### Scenario: Reset one side
- **WHEN** an editor resets top margin to zero and saves
- **THEN** top margin becomes zero and the other seven values retain their saved values

#### Scenario: Persist complete padding utilities
- **WHEN** an editor selects right padding 4 and left margin 8 and saves
- **THEN** the stored values are the complete side-specific utilities rather than bare numeric tokens

### Requirement: Spacing applies to the outer block wrapper
The public Image block SHALL apply each padding and margin value to the matching side of its outer div, including when no media is selected. Previously saved bare numeric padding tokens SHALL render as the same padding. Missing or unsupported values, including a utility for another side or family, SHALL resolve independently to zero padding or an `Auto` margin. Spacing SHALL retain centering and explicit image dimensions.

#### Scenario: Render asymmetric padding
- **WHEN** a block has top 2, right 4, bottom 6, and left 8 padding
- **THEN** its outer div has top 0.5rem, right 1rem, bottom 1.5rem, and left 2rem padding
- **AND** these values are not applied as padding to the image or figure

#### Scenario: Padding with centered images
- **WHEN** a captioned or uncaptioned image with explicit dimensions and nonzero padding is rendered
- **THEN** it is centered within the padded content area, retains its dimensions, and the wrapper encloses its full height plus vertical padding so following blocks begin below it

#### Scenario: Render asymmetric margin
- **WHEN** a block has valid unequal Top, Right, Bottom, and Left margin values
- **THEN** its outer div applies each margin to the matching side without applying margin to the image or figure

#### Scenario: Missing or invalid spacing
- **WHEN** a side's stored padding or margin is absent or outside the supported values
- **THEN** that value renders as zero padding or an `Auto` margin while valid values on other sides and in the other spacing family remain effective

#### Scenario: Render previously saved numeric spacing
- **WHEN** a block saved before this change stores bare numeric padding tokens such as top `2` and left `8`
- **THEN** it renders with top 0.5rem and left 2rem padding without being re-saved

#### Scenario: Reject another side's utility
- **WHEN** a side's stored spacing is a utility for a different side or spacing family
- **THEN** that value renders as zero padding or an `Auto` margin

#### Scenario: Padding without media
- **WHEN** a block has padding or margin settings but no selected media
- **THEN** the outer div retains its spacing and contains no image, figure, or figcaption
