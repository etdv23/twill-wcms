# rich-text Specification

## Purpose

Let editors place media-library images and provider iframes in enhanced rich text, preserving supported presentation through editing, saving and rendering. Provide readable public typography in light and dark themes. The Rich Text block was formerly named Text.

## Requirements

### Requirement: Rich Text block provides an image picker
The translated Rich Text block editor SHALL provide an image toolbar action that opens Twill's image media library and supports choosing an existing image or uploading a new one.

#### Scenario: Choose an existing image
- **WHEN** an editor clicks the image action and selects an existing image in the media library
- **THEN** the editor can insert that image into the active Rich Text block's text body

#### Scenario: Upload and select an image
- **WHEN** an editor clicks the image action, uploads a new image in the media library, selects the uploaded image in the grid, and presses Insert
- **THEN** the uploaded image appears in the active Rich Text block's text body

#### Scenario: Cancel image selection
- **WHEN** an editor closes the media library without inserting an image
- **THEN** the Rich Text block content remains unchanged

### Requirement: Selected image becomes editable content
The editor SHALL insert one image at the cursor position saved when the picker opened. Its `src` SHALL be the media's usable image URL, and its `alt` the media's alternative text or an empty string. It SHALL occupy its own `div` row with an image-level width constraint to prevent editor overflow. The image and its alignment SHALL survive editing, saving, reopening, and locale switching without removing surrounding text or previously inserted images.

#### Scenario: Insert within existing text
- **WHEN** an editor selects an image while the cursor is between two passages of text and confirms the selection
- **THEN** exactly one image appears at that insertion position in its own row and both passages remain intact

#### Scenario: Persist translated content
- **WHEN** an editor inserts an image into one locale, aligns it right, saves the Rich Text block, switches locale, and later reopens the saved locale
- **THEN** the chosen locale still contains its image with the same URL, alternative text, row wrapper, and alignment, and the other locale's content is unchanged

#### Scenario: Oversized image
- **WHEN** an inserted image's natural width exceeds the available editor width
- **THEN** the image remains within the editor and its image element carries the width constraint without relying on a global image stylesheet

#### Scenario: Reopen legacy image markup
- **WHEN** a Rich Text block containing a previously saved bare `img` element is reopened in the editor
- **THEN** the image remains editable with its URL and alternative text intact and can be saved in the new wrapped format

### Requirement: Site renders saved inline images
The public Rich Text block SHALL render inserted image elements within the saved text body so visitors can see them in their intended content order. Newly saved images SHALL render inside their own `div` rows with their chosen left, center, or right placement and an image-level width constraint so they do not overflow the available content width.

#### Scenario: View a published Rich Text block
- **WHEN** a visitor views a page containing a Rich Text block with an inserted image
- **THEN** the rendered text includes an `img` element whose `src` points to the selected image and whose `alt` matches the saved alternative text

#### Scenario: View an aligned oversized image
- **WHEN** a visitor views a Rich Text block with an image aligned center whose natural width exceeds its containing row
- **THEN** the image appears centered in its `div` row without exceeding the available width

#### Scenario: View previously saved bare image
- **WHEN** a visitor views a Rich Text block saved before image wrappers were introduced
- **THEN** the existing image remains visible with its source and alternative text intact

### Requirement: Active image can be aligned
The Rich Text block editor SHALL visually identify the active image and offer image-specific left, center, and right placement controls when the image is selected or the caret is immediately adjacent to it. Choosing a placement SHALL affect only that image and SHALL not change the alignment of surrounding text or other images.

#### Scenario: Select image
- **WHEN** an editor selects an image in the Rich Text block
- **THEN** that image is visibly highlighted and left, center, and right image placement controls are available with the current placement indicated

#### Scenario: Caret next to image
- **WHEN** the editing caret is immediately before or after an image row without selecting its image node
- **THEN** that image is visibly identified as active and its placement controls are available

#### Scenario: Change image placement
- **WHEN** an editor chooses right placement for the active image
- **THEN** that image appears on the right of its row while nearby text and other images keep their prior alignment

#### Scenario: Move away from image
- **WHEN** the editor moves the selection to text that is not adjacent to an image
- **THEN** no image remains highlighted and the image-specific placement controls are hidden

### Requirement: Image-specific controls appear beside the active image
The Rich Text block editor SHALL display image alignment and optional width and height controls in a contextual menu near the active image, not in the main formatting toolbar. The main toolbar SHALL retain its Insert image action.

#### Scenario: Select an image
- **WHEN** an editor selects an image in the Rich Text block
- **THEN** a menu near that image offers left, center, and right placement and separate width and height controls reflecting that image's saved values, while the main toolbar offers no image-specific placement or dimension controls

#### Scenario: Caret next to image
- **WHEN** the editing caret is immediately before or after an image row
- **THEN** the contextual menu appears next to that active image with its current controls and values

#### Scenario: Move to unrelated content
- **WHEN** the editor moves the selection to text that is not adjacent to an image
- **THEN** the image-specific menu disappears while the Insert image toolbar action remains available

#### Scenario: Edit a control within the menu
- **WHEN** an editor focuses a width or height input in the contextual menu or activates an alignment control
- **THEN** the menu remains usable for the same image long enough to apply the change without affecting another image or losing an in-progress dimension entry

#### Scenario: Read-only or disabled editor
- **WHEN** the editor is read-only or disabled
- **THEN** the contextual image controls cannot change image alignment or dimensions

### Requirement: Active image dimensions are optional and editable
The Rich Text block editor SHALL offer separate width and height controls for the active image. Each control SHALL accept a positive pixel value or be left unset, and changes SHALL affect only that image.

#### Scenario: Select an image for sizing
- **WHEN** an editor selects an image or places the caret immediately adjacent to its row
- **THEN** width and height controls appear for that image and reflect its currently saved values, if any

#### Scenario: Leave dimensions unset
- **WHEN** an editor inserts an image and does not set either dimension
- **THEN** the image has no explicit width or height and keeps its natural aspect ratio within the existing content-width limit

#### Scenario: Set width only
- **WHEN** an editor sets a positive width and leaves height unset
- **THEN** only the image's width is explicit and its height is automatic

#### Scenario: Set height only
- **WHEN** an editor sets a positive height and leaves width unset
- **THEN** only the image's height is explicit and its width is automatic

#### Scenario: Set both dimensions
- **WHEN** an editor sets positive width and height values
- **THEN** both dimensions are applied to that image even when they change its natural aspect ratio

#### Scenario: Clear a dimension
- **WHEN** an editor clears a previously set dimension
- **THEN** that dimension becomes automatic without changing the other dimension, image alignment, or adjacent content

#### Scenario: No active image or editing disabled
- **WHEN** no image is active, or the editor is disabled or read-only
- **THEN** dimensions cannot be changed

### Requirement: Explicit image dimensions persist and render
The Rich Text block SHALL preserve each image's optional explicit width and height independently across editing, saving, reopening, and locale switching, and SHALL render those dimensions in published content without adding dimensions to images that have none.

#### Scenario: Reopen and publish a sized image
- **WHEN** an editor sizes an image in one locale, saves, reopens that locale, and publishes the block
- **THEN** the editor controls and public image reflect the saved dimensions, while the other locale and other images retain their own dimensions

#### Scenario: Reopen legacy unsized markup
- **WHEN** an editor reopens a previously saved bare image or wrapped image with no explicit dimensions
- **THEN** the image remains editable with both sizing controls unset and saving does not invent explicit dimensions

### Requirement: Enhanced rich text accepts iframe embed code

The enhanced editor SHALL show an Insert embed toolbar button independently of image controls. It SHALL open a textarea with Insert and Cancel actions. A submission SHALL contain one complete iframe with an absolute HTTP or HTTPS source and no credentials or inline document. The editor SHALL insert a block at the cursor position recorded when the textarea opened and retain the iframe source, title, and valid positive pixel dimensions.

#### Scenario: Insert provider embed code
- **WHEN** an editor pastes the iframe snippet copied from a video provider and chooses Insert
- **THEN** one iframe block appears at the saved cursor position and the surrounding text is kept

#### Scenario: Reject invalid embed code
- **WHEN** an editor submits a bare URL, a script element, multiple elements, an iframe with an inline document, or an iframe with an invalid source
- **THEN** the editor shows a validation error, keeps the textarea open, and leaves the document unchanged

#### Scenario: Cancel or disable editing
- **WHEN** an editor cancels or the field becomes read-only or disabled
- **THEN** the textarea closes without inserting an iframe

### Requirement: Iframe blocks use rich-text alignment controls

An iframe SHALL be selectable as a block. The editor's existing alignment controls SHALL apply to the iframe's wrapper. New embeds SHALL default to left alignment, and previously saved bare iframes SHALL remain editable.

#### Scenario: Align an embed
- **WHEN** an editor selects an embed and chooses left, center, or right alignment
- **THEN** the iframe moves within its wrapper, and the alignment is retained when the content is reopened and rendered on the site

### Requirement: Rich-text iframe embeds are sanitized before persistence

Post bodies and translated Rich Text blocks, including nested blocks, SHALL be sanitized before saving content or revision payloads and before hydrating previews. Invalid iframes SHALL be removed. Valid iframes SHALL retain their source, title, and positive pixel dimensions. The sanitizer SHALL replace all other attributes with fixed sandbox, lazy-loading, fullscreen, referrer, and width constraint attributes.

#### Scenario: Persist and render a valid embed
- **WHEN** an editor saves and reopens a Post or Rich Text block containing an embed
- **THEN** the iframe retains its source and position, and public rendering constrains it to the available width

#### Scenario: Render a YouTube player
- **WHEN** the source is an HTTPS video embed on the official YouTube or YouTube privacy-enhanced domain
- **THEN** the fixed sandbox also allows the player to keep its own origin

#### Scenario: Sanitize a crafted request
- **WHEN** a crafted Post or block submission includes an iframe with an invalid source or unapproved attributes
- **THEN** the stored content omits invalid iframes and unapproved attributes while retaining surrounding content

### Requirement: Public rich text is typographically styled
Rich text rendered by the Rich Text block, Accordion item bodies and Banner descriptions SHALL be styled by the package's published stylesheet. Headings SHALL use distinct sizes and weights, lists SHALL show markers and indentation, and paragraphs, links, quotes and inline images SHALL have readable spacing.

#### Scenario: Render headings and lists
- **WHEN** a Rich Text block containing an `h2`, an `h3`, a bulleted list and a numbered list is rendered with the published package assets
- **THEN** the headings are visibly larger and bolder than body text, and the lists show bullets and numbers with indentation

#### Scenario: Published stylesheet contains the styles
- **WHEN** the package assets are built
- **THEN** the compiled stylesheet contains rules for the typography class used by those blocks

### Requirement: Rich text adapts to dark text themes
Rich text inside a block whose text theme is light-on-dark SHALL use the inverted typography palette, and every dark-mode surface colour the package's block markup references SHALL be defined in the compiled stylesheet.

#### Scenario: Banner with light text
- **WHEN** a Banner using the light text theme renders a description containing a link and a list
- **THEN** the description text, link and list markers use the inverted palette and remain legible on the dark background

#### Scenario: Dark-mode accordion surface
- **WHEN** an Accordion is rendered under dark mode
- **THEN** its item surface receives a defined dark background colour rather than an unstyled class
