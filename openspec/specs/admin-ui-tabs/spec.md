# admin-ui-tabs Specification

## Purpose

Provide reusable, compact, accessible tab navigation for Twill admin block settings without changing how block form fields are edited or saved.

## Requirements

### Requirement: Package-provided tabs are usable in Twill block forms
The system SHALL make the tabs component available to block forms rendered by the `twill-wcms` package after the supported admin asset installation and build process.

#### Scenario: Component available in an installed admin
- **WHEN** the package's admin assets are installed and built and an editor opens a block form containing tabs
- **THEN** the tabs and their panels render as interactive admin UI rather than an unknown component or raw markup

### Requirement: Tabs show one panel at a time without losing edits
The tabs component SHALL show a labeled list of tabs and exactly one associated panel at a time. It SHALL select the first tab initially unless a valid initial selection is supplied and SHALL retain form state in inactive panels when users switch tabs.

#### Scenario: Selecting a tab
- **WHEN** an editor selects a tab
- **THEN** its associated panel becomes visible, other panels are hidden, and the selected tab is visually distinguishable

#### Scenario: Switching away from a field and back
- **WHEN** an editor changes a field in one panel, switches to another tab, and returns
- **THEN** the edited field still contains its unsaved value

#### Scenario: Invalid initial selection
- **WHEN** the initial selection does not match a supplied tab
- **THEN** the first supplied tab is selected

### Requirement: Tabs support keyboard and assistive technology
The tabs component SHALL expose its tab-to-panel relationships, active state, and keyboard-operable tab navigation, with unique relationships for multiple instances on the same page.

#### Scenario: Keyboard navigation
- **WHEN** a keyboard user focuses a tab and uses arrow keys to move among tabs, then activates a tab
- **THEN** the focused and selected tab are operable without a pointer, and its associated panel is available to assistive technology

#### Scenario: Multiple block instances
- **WHEN** two blocks with tabs are present on one form
- **THEN** each tab controls only its own panel and has a distinct accessible tab-to-panel association

### Requirement: Existing block settings remain editable and saveable
The group and grid block settings SHALL remain organized under their “Block settings” disclosure and tabs. Grid SHALL preserve its columns, gap, alignment, and advanced behavior while replacing aggregate margin and padding with the package's shared per-side Spacing tab. Group SHALL preserve its layout, row-only, background, border, and advanced settings while expanding per-side padding to the shared padding and margin controls.

#### Scenario: Editing group settings
- **WHEN** an editor changes the Group layout, row-only settings, per-side padding and margin, background, theme, border, or advanced fields across tabs and saves the form
- **THEN** the supported settings are saved and shown on reload, mode-specific and style-dependent values are retained, and row-only settings still respond to the selected layout

#### Scenario: Editing grid settings
- **WHEN** an editor changes columns, gap, alignment, per-side padding and margin, or advanced Grid settings across tabs and saves the form
- **THEN** the supported settings are saved and shown on reload, while legacy aggregate spacing fields are absent and do not affect rendering

#### Scenario: Collapsing settings
- **WHEN** an editor closes and reopens “Block settings”
- **THEN** the disclosure continues to work and all tabbed settings remain accessible
