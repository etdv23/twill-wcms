# svg-icon-selection Specification

## Purpose

Defines a reusable, extensible way for editors to select trusted SVG icons and for site templates to render those icons inline without storing SVG markup.

## Requirements

### Requirement: Icon collections are explicitly registered
The system SHALL expose icons only from explicitly registered collections, SHALL provide Lucide by default, and SHALL support additional collections without changing persisted icon keys.

#### Scenario: Use the default collection
- **WHEN** the package boots with no application-defined icon collections
- **THEN** the Lucide collection is available for selection and rendering

#### Scenario: Register another collection
- **WHEN** an application registers a collection with a unique namespace and searchable catalog
- **THEN** that collection becomes available through the same selection and rendering interfaces

#### Scenario: Duplicate collection namespace
- **WHEN** two collections register the same namespace
- **THEN** the system rejects the conflicting registration

### Requirement: Persisted icons use stable namespaced keys
The system SHALL persist only a validated namespaced icon key in the form `<collection>:<icon>` and SHALL NOT persist editor-supplied SVG markup.

#### Scenario: Save a valid icon
- **WHEN** an editor selects the Lucide `house` icon
- **THEN** the system stores `lucide:house`

#### Scenario: Clear an icon
- **WHEN** an editor clears an optional icon field
- **THEN** the system stores no icon key

#### Scenario: Submit an unknown icon
- **WHEN** a request submits an unknown collection or icon name
- **THEN** the system rejects the value

#### Scenario: Submit SVG markup
- **WHEN** a request submits raw SVG markup instead of a registered key
- **THEN** the system rejects the value

### Requirement: Editors can search and preview icons
The system SHALL provide a Twill form field that lets editors search registered icon catalogs, preview matches, select one icon, inspect the current selection, and clear an optional selection. The field SHALL render at most a bounded number of results at a time and SHALL let editors reveal further matches.

#### Scenario: Search icons
- **WHEN** an editor searches by an icon's name or registered search terms
- **THEN** the field displays matching icons with their names and inline previews

#### Scenario: Select an icon
- **WHEN** an editor chooses a search result
- **THEN** the field records its namespaced key and displays the current selection

#### Scenario: Edit an existing value
- **WHEN** an editor opens a form containing a valid saved icon key
- **THEN** the field displays the corresponding icon and name

#### Scenario: Many matches
- **WHEN** an editor opens the picker with an empty search over a catalog of more than 2,000 icons
- **THEN** only the first page of results is rendered, the total number of matches is indicated, and a control reveals more results

### Requirement: Icon selection is keyboard accessible
The icon field SHALL expose keyboard-operable search, selection, and clear controls with discernible labels and visible focus behavior. Keyboard focus and the active result SHALL always correspond to the result visibly at that position in the current, filtered list.

#### Scenario: Select without a pointer
- **WHEN** an editor navigates the icon picker using only a keyboard
- **THEN** the editor can search, focus a result, select it, and close the picker

#### Scenario: Navigate after filtering
- **WHEN** an editor types a search that changes and reorders the results, then presses the arrow keys
- **THEN** focus moves through the visible results in their displayed order, and pressing Enter selects the focused icon

### Requirement: Registered icons render as trusted inline SVG
The system SHALL provide a Blade component that validates a namespaced key through the icon registry and renders the registered icon as inline SVG rather than an image URL.

#### Scenario: Render a Lucide icon
- **WHEN** a template renders a valid Lucide key
- **THEN** the component outputs the trusted Lucide SVG inline with `currentColor` behavior

#### Scenario: Render an unknown key
- **WHEN** a template requests an unknown or malformed icon key
- **THEN** the component emits no SVG and does not render untrusted markup

### Requirement: Templates can style icons safely
The icon component SHALL accept safe presentation attributes such as CSS classes, width, and height without allowing callers to replace the registered SVG body.

#### Scenario: Apply presentation attributes
- **WHEN** a template supplies classes and dimensions for a valid icon
- **THEN** the component applies them to the rendered SVG

#### Scenario: Attempt to replace markup
- **WHEN** a caller supplies raw SVG content or executable attributes
- **THEN** the component ignores or rejects the unsafe input

### Requirement: Icons are decorative by default
The icon component SHALL hide icons from assistive technology by default and SHALL support an explicit accessible label when an icon conveys meaning independently.

#### Scenario: Render a decorative menu icon
- **WHEN** a template renders an icon beside a visible MenuItem label without an icon label
- **THEN** the SVG is marked as hidden from assistive technology

#### Scenario: Render a meaningful standalone icon
- **WHEN** a template supplies an accessible icon label
- **THEN** the SVG exposes that label according to accessible SVG semantics

### Requirement: Icon catalog responses are cacheable
The admin icon catalog endpoint SHALL build each catalog once per installed icon set and SHALL serve it with HTTP caching validators, so repeated requests do not re-render every icon preview.

#### Scenario: Repeated catalog request
- **WHEN** the catalog is requested twice without any change to the registered collections
- **THEN** the second request is served from the cached catalog, and a request presenting the previous validator receives a not-modified response

#### Scenario: Catalog changes
- **WHEN** an application registers an additional collection or upgrades the icon package
- **THEN** the next catalog response reflects the change

### Requirement: Malformed icon lookups are rejected
The admin icon lookup SHALL accept only a single string key and SHALL respond to any other input with a client validation error rather than a server error.

#### Scenario: Array key parameter
- **WHEN** an authenticated editor requests the icon lookup with `key[]=lucide:home`
- **THEN** the response is a validation error and no server error is logged
