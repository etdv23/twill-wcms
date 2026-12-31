# content-templates Specification

## Purpose

Lets editors choose how each Page and Post is framed on the site (contained, full-width or blank), with a separate template list per content type that each host can extend or adjust through configuration.

## Requirements

### Requirement: Pages and Posts store a template
Each Page and each Post SHALL have one template value, shared by all locales and not translated. A new or existing entry without an explicit choice SHALL have the template `default`. The stored template SHALL be part of each revision.

#### Scenario: Shared across locales
- **WHEN** an editor selects the `full-width` template on a Page and saves
- **THEN** reopening the Page in any locale shows `full-width`

#### Scenario: Existing entries default
- **WHEN** the package update is installed on a database that already holds Pages and Posts
- **THEN** every existing Page and Post has the template `default`

#### Scenario: Restore a revision's template
- **WHEN** an editor changes a Post's template from `default` to `blank`, saves, and then restores the earlier revision
- **THEN** the restored form shows the template `default`

### Requirement: Editors choose the template from a select box
The Page and Post admin forms SHALL each show a single-choice select labelled "Template" listing every template configured for that content type by its label, in configured order, with `default` preselected for new entries.

#### Scenario: Package options
- **WHEN** an editor opens a Page or Post form on a host without template configuration
- **THEN** the Template select lists Default, Full-width and Blank, in that order

#### Scenario: Host-added option appears
- **WHEN** the host configures an extra Page template `landing` labelled "Landing"
- **THEN** the Template select on the Page form also lists Landing
- **AND** the Template select on the Post form does not list Landing

### Requirement: The package defines three templates
Without host configuration the package SHALL provide, separately for Pages and for Posts, `default` (header and footer shown, main content in a width-limited container), `full-width` (header and footer shown, main content not width-limited) and `blank` (no header or footer, main content not width-limited).

#### Scenario: Blank presentation
- **WHEN** a host renders a Page whose template is `blank`
- **THEN** the resolved template reports no header, no footer and no width-limited container

#### Scenario: Default presentation
- **WHEN** a host renders a Post whose template is `default`
- **THEN** the resolved template reports header, footer and a width-limited container

### Requirement: Hosts configure templates by key
The package SHALL read Page templates from `twill-wcms.pages.templates` and Post templates from `twill-wcms.posts.templates`, each keyed by template key and resolved independently. A host entry SHALL add a template to that list or override its label and presentation flags; omitted templates, flags and other module settings SHALL keep their defaults. A host SHALL be able to remove any template except `default`.

#### Scenario: Add a template without restating defaults
- **WHEN** the host configuration defines only a `landing` Page template
- **THEN** the resolved Page templates are Default, Full-width, Blank and Landing

#### Scenario: Override a package label
- **WHEN** the host configuration sets the Post `full-width` label to "Wide"
- **THEN** the Post select shows "Wide" for `full-width` and the other Post templates are unchanged

#### Scenario: Lists are independent
- **WHEN** the host configuration overrides the Post `full-width` label
- **THEN** the Page select still shows "Full-width" for `full-width`

#### Scenario: Remove a package template
- **WHEN** the host configuration removes `blank` from the Page templates
- **THEN** Blank is no longer offered for Pages and saving a Page with `blank` is rejected
- **AND** Posts still offer and accept `blank`

#### Scenario: Default cannot be removed
- **WHEN** the host configuration removes `default` from either list
- **THEN** Default is still offered in that list and remains its fallback template

#### Scenario: Override only the Page prefix
- **WHEN** the host sets only `twill-wcms.pages.url_prefix`
- **THEN** the Page and Post template lists keep their package defaults

#### Scenario: Cached configuration
- **WHEN** a host builds the Laravel configuration cache with a templates override and boots from that cache
- **THEN** the resolved templates are the same as without the cache

### Requirement: Only configured templates are accepted
Saving a Page or Post SHALL be rejected with a validation message when the submitted template is not a key of that content type's configured template list.

#### Scenario: Unknown template submitted
- **WHEN** a request saves a Page with the template `does-not-exist`
- **THEN** the save is rejected with a validation message and the stored template is unchanged

#### Scenario: Template from the other list submitted
- **WHEN** the host configures `landing` only for Pages and a request saves a Post with the template `landing`
- **THEN** the save is rejected with a validation message

### Requirement: Unknown stored templates fall back to default
When a stored template key is no longer in its content type's template list, the template resolved for rendering SHALL be `default`, and the admin form SHALL preselect `default`.

#### Scenario: Option removed after use
- **WHEN** a Page stored with `landing` is rendered after the host removes the `landing` template
- **THEN** the Page resolves to the `default` template

### Requirement: Resolved templates are available to rendering
For any Page or Post, the package SHALL expose the resolved template's key, label and whether it shows the header, shows the footer, and wraps main content in a width-limited container. The package SHALL NOT register public routes, layouts, headers or footers for templates.

#### Scenario: Host reads the presentation flags
- **WHEN** a host template reads the resolved template of a Page stored with `full-width`
- **THEN** it receives the key `full-width`, the label "Full-width", header and footer shown, and no width-limited container

#### Scenario: Admin preview honors the container
- **WHEN** an editor previews a Page or Post whose template is `full-width` and then one whose template is `default`
- **THEN** the full-width preview's main content is not width-limited and the default preview's main content is
