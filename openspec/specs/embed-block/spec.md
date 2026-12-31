# embed-block Specification

## Purpose

Let editors place standalone provider embeds in Page and Post layouts with consistent block settings and isolated script execution.

## Requirements

### Requirement: Embed is available in the block editor

The Page and Post block editors SHALL offer an **Embed** block. It SHALL provide a translated input for one complete iframe or one approved provider script snippet. An empty input SHALL be allowed and render no player.

#### Scenario: Save and reopen a standalone embed
- **WHEN** an editor saves a valid snippet in a Page or Post Embed block
- **THEN** reopening the block shows editable embed code for that locale, and preview and public rendering show the embed

### Requirement: Embed layout uses standard block settings

Embed SHALL offer Left, Center, and Right alignment with Left as the default. Alignment SHALL position the iframe inside the block's outer wrapper. The block SHALL use the shared Spacing settings and expose the standard Anchor and Additional HTML classes fields under Advanced. These settings SHALL be shared across locales.

#### Scenario: Align an iframe independently of its block
- **WHEN** an editor centers or right-aligns an iframe narrower than its wrapper
- **THEN** the player moves inside the wrapper, while the wrapper retains its own saved margin, padding, anchor, and classes

#### Scenario: Render within a narrow layout
- **WHEN** an iframe's saved width exceeds its container
- **THEN** the iframe stays within the available width

### Requirement: Standalone iframes follow the rich-text iframe policy

The block SHALL apply the same source, title, dimension, and sandbox policy as rich-text iframes. The renderer SHALL build the iframe from approved values rather than outputting the submitted HTML.

#### Scenario: Save an iframe copied from a provider
- **WHEN** a valid iframe contains provider-supplied sandbox, style, or event-handler attributes
- **THEN** only accepted iframe data is retained and the package supplies the rendering attributes

### Requirement: Approved scripts run only in an isolated frame

An installation SHALL explicitly approve script endpoints through trusted configuration; the default SHALL approve none. A snippet SHALL contain one approved external HTTPS script and only the declarative markup accepted for that provider. Inline JavaScript SHALL be rejected. The renderer SHALL generate the child document from approved values and SHALL never run provider scripts in the parent page.

#### Scenario: Render an approved provider
- **WHEN** the snippet matches a configured provider, contains only accepted fields, and the host page's Content Security Policy permits the provider's resources
- **THEN** the script runs in a sandboxed iframe without the parent origin, top-level navigation, or pop-up permissions

#### Scenario: Host page restricts scripts
- **WHEN** a host page or preview has a Content Security Policy that blocks the approved provider script
- **THEN** the script does not load in the sandboxed iframe; the block does not relax the host policy

#### Scenario: Reject unapproved script content
- **WHEN** a snippet uses an unapproved source, unapproved companion markup, inline JavaScript, or an inline event handler
- **THEN** the editor reports a validation error and the snippet is not saved or executed

### Requirement: Embed policy applies to all block rendering paths

The server SHALL validate embed submissions for Page and Post blocks, including nested blocks, before saving or creating revision payloads. Preview and public rendering SHALL apply the current policy to stored or submitted embed data, including revisions, and omit any embed that fails it.

#### Scenario: Submit an invalid embed outside the editor
- **WHEN** a request submits a malformed or disallowed embed directly
- **THEN** validation reports the error on the affected block and locale, and no active markup is saved or previewed

#### Scenario: Remove a previously approved provider
- **WHEN** a provider is removed from the trusted configuration
- **THEN** its saved or revisioned embeds no longer load in either previews or public pages
