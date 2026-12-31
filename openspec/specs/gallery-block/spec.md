# gallery-block Specification

## Purpose

Let editors present up to twenty related images as one block, with an optional title and description, as a grid or a carousel whose markup a site's lightbox can use unchanged. Images are shared across locales; the title and description are translated.

## Requirements

### Requirement: Gallery images
A Gallery SHALL offer one media field that accepts up to 20 images, which the editor can reorder. The selected images SHALL be shared across locales. Drafts and published content MAY contain no images.

#### Scenario: Image count boundary
- **WHEN** an editor adds images to a Gallery
- **THEN** the twentieth image is accepted and the media field offers no way to add a twenty-first

#### Scenario: Reorder and reopen
- **WHEN** an editor moves the last image to the first position, saves and reopens the page
- **THEN** the images appear in the new order in the editor and in the rendered gallery

#### Scenario: Switch locale
- **WHEN** an editor selects images and switches the editing locale
- **THEN** the same images remain selected in the same order

### Requirement: Rendered image count is bounded
The public gallery SHALL render at most the first 20 saved images in saved order, even if stored content holds more.

#### Scenario: Stored content exceeds the limit
- **WHEN** a Gallery whose stored content references 21 images is rendered
- **THEN** only the first 20 images in saved order are rendered

### Requirement: Localized title and description
A Gallery SHALL own a translated plain-text title and a translated rich-text description. The description editor SHALL offer text formatting, lists and links, and SHALL NOT offer image or video insertion. Both fields are optional.

#### Scenario: Localized text
- **WHEN** an editor saves different titles and descriptions for two locales
- **THEN** each locale reloads and renders its own title and description

#### Scenario: Description toolbar
- **WHEN** an editor opens the Gallery description editor
- **THEN** it offers formatting, list and link controls and no image or video control

### Requirement: Presentation mode
The Layout settings tab SHALL offer Presentation with the options Grid and Carousel. Grid SHALL be the default. The selection SHALL be shared across locales.

#### Scenario: New gallery
- **WHEN** an editor adds a Gallery and opens its Layout tab
- **THEN** Presentation is set to Grid

#### Scenario: Unknown stored presentation
- **WHEN** a Gallery with a missing or unsupported presentation value is rendered
- **THEN** it renders as a grid

### Requirement: Carousel navigation options
While Presentation is Carousel, the Layout tab SHALL show "Show navigation arrows" and "Show indicators" checkboxes, both on by default. They SHALL be hidden while Presentation is Grid, and values entered while hidden SHALL be kept.

#### Scenario: Switch to carousel
- **WHEN** an editor changes Presentation from Grid to Carousel
- **THEN** both checkboxes appear and are on

#### Scenario: Toggle back to grid
- **WHEN** an editor turns off indicators, switches Presentation to Grid and back to Carousel, then saves and reopens
- **THEN** indicators remain off and navigation arrows remain on

### Requirement: Gallery spacing and advanced settings
The Spacing tab SHALL expose the package's shared per-side padding and margin controls under the Gallery's own prefix. The Advanced tab SHALL expose Anchor and Additional HTML classes. All settings SHALL be shared across locales.

#### Scenario: Save settings
- **WHEN** an editor sets asymmetric padding and margin, the anchor `photos` and the classes `team gallery-wide`, saves and reopens
- **THEN** the settings survive reopening and switching locales, and the gallery wrapper has `id="photos"`, both classes and the matching spacing

#### Scenario: Unsafe anchor or classes
- **WHEN** a saved Gallery has an anchor containing spaces or a non-string value, or classes containing unsupported characters
- **THEN** the invalid anchor is omitted, unsupported class fragments are dropped, and the gallery still renders

### Requirement: Gallery wrapper and heading
The public gallery SHALL render one outer wrapper carrying the block classes, spacing, anchor and additional classes. A title with non-whitespace text SHALL render escaped as a heading. A description with readable text SHALL render as rich-text HTML. Blank fields SHALL render no element.

#### Scenario: Title and description present
- **WHEN** a Gallery with the title `<Team> & friends` and a formatted description is rendered
- **THEN** the heading shows the title as literal escaped text and the description keeps its formatting

#### Scenario: Markup-only description
- **WHEN** the description is empty, whitespace-only or contains only markup such as `<p></p>`
- **THEN** no description element is rendered

#### Scenario: No images
- **WHEN** a Gallery with a title and no images is rendered
- **THEN** the wrapper and title render and no grid, carousel or image element is emitted

### Requirement: Grid presentation
In Grid presentation the gallery SHALL render its images as a responsive grid, in saved order, with more columns on wider viewports. Each image SHALL use its media alternative text.

#### Scenario: Render a grid
- **WHEN** a Grid gallery with five images is rendered
- **THEN** five images appear in saved order inside one grid, each with its alternative text, and no carousel controls are emitted

### Requirement: Carousel presentation
In Carousel presentation the gallery SHALL render one slide per image in saved order, the first initially visible, using the package's interactive carousel demo. The carousel SHALL NOT advance automatically.

#### Scenario: Navigate a carousel
- **WHEN** a reviewer opens the preview of a carousel with three images and activates the next arrow by keyboard
- **THEN** the second slide becomes visible, the active indicator moves to the second position, and the carousel does not advance on its own afterwards

#### Scenario: Independent carousels
- **WHEN** a page renders two carousels and a reviewer advances the first
- **THEN** the second carousel is unaffected

### Requirement: Stable carousel height
The carousel SHALL keep the same height while it changes slides, whatever the dimensions of each image. Each slide image SHALL be shown whole, scaled to fit a fixed 16:9 frame, rather than cropped.

#### Scenario: Images of different shapes
- **WHEN** a reviewer advances a carousel holding a landscape, a portrait and a wide image
- **THEN** the carousel's height is the same on every slide and each image is fully visible within it

### Requirement: Carousel controls follow the settings
Navigation arrows SHALL render only when "Show navigation arrows" is on, and indicators only when "Show indicators" is on. With fewer than two images, neither SHALL render. Arrows and indicators SHALL be buttons with accessible labels, and the indicator for the visible slide SHALL be marked current.

#### Scenario: Controls switched off
- **WHEN** a carousel with arrows off and indicators on is rendered
- **THEN** indicator buttons are rendered and no previous or next buttons are rendered

#### Scenario: Single image
- **WHEN** a carousel with one image and both checkboxes on is rendered
- **THEN** the image renders and neither arrows nor indicators are emitted

#### Scenario: Missing switch values
- **WHEN** a carousel saved without either checkbox value is rendered
- **THEN** both arrows and indicators render

### Requirement: Stable, unique element identifiers
Element identifiers and lightbox group names in the gallery markup SHALL be derived from the saved block rather than generated randomly. Two galleries on one page SHALL NOT share an identifier or a lightbox group name.

#### Scenario: Stable markup across requests
- **WHEN** the same saved gallery is rendered in two separate requests
- **THEN** both responses contain byte-identical gallery markup

#### Scenario: Two galleries on one page
- **WHEN** a page renders two galleries
- **THEN** no element identifier or lightbox group name is shared between them

### Requirement: Lightbox-ready markup
Every rendered gallery image SHALL carry a `data-lightbox` attribute holding the image's full-size URL. The gallery root SHALL carry a `data-lightbox-group` attribute unique to that gallery. This SHALL apply to both presentations. The package SHALL NOT load a lightbox script.

#### Scenario: Grid with a lightbox
- **WHEN** a site loads LiteLight on a page containing a grid gallery and calls `init()` without options
- **THEN** activating an image opens it full size and the lightbox navigates only among that gallery's images in saved order

#### Scenario: Two galleries
- **WHEN** a page with two galleries is rendered
- **THEN** each gallery's images share one group name, different from the other gallery's

#### Scenario: Package preview
- **WHEN** a reviewer opens the package preview of a gallery
- **THEN** no lightbox script or stylesheet is requested by the package

### Requirement: Renderer-independent content
Consumers SHALL be able to read the ordered images with their alternative text and captions, the translated title and description, the presentation mode, the carousel checkboxes and the wrapper settings, without parsing the reference HTML or loading the demo JavaScript.

#### Scenario: Use a different frontend
- **WHEN** a consuming frontend reads a saved Gallery without the package demo assets
- **THEN** it can obtain the images in saved order with their alternative text and captions, the localized title and description, the presentation mode and both carousel checkboxes

### Requirement: Carousel preview assets
The package's single shared preview JavaScript entry SHALL initialize TW Elements Carousel alongside its existing components. Tailwind SHALL find the classes the carousel applies at runtime by scanning that component's source, not through an inline class list.

#### Scenario: Compiled preview assets
- **WHEN** a reviewer opens the preview of a page containing a carousel gallery and an accordion
- **THEN** the published stylesheet and module script load successfully, the carousel transitions between slides, and the accordion still expands and collapses

#### Scenario: Repeatable build
- **WHEN** the package is built twice from unchanged sources
- **THEN** both builds emit identical assets that include the carousel's runtime classes
