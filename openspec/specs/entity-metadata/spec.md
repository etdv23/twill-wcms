# entity-metadata Specification

## Purpose

Let developers attach extra, declared key-value data to CMS entities such as Pages and Posts, with the package handling storage, validation, form loading, revisions and reads in one consistent way while developers build the admin fields themselves.

## Requirements

### Requirement: Metadata keys are declared per entity
The system SHALL store, validate, load and return metadata only for keys declared for the entity's model. A declaration SHALL name the key, say whether it is translated, and MAY give value validation rules and a value type. A model's declarations SHALL also apply to its subclasses.

#### Scenario: Declared key is stored
- **WHEN** a key is declared for Pages and an editor submits a value for it on a Page
- **THEN** the value is stored for that Page

#### Scenario: Undeclared key is ignored
- **WHEN** a request submits a value for a key that is not declared for the entity
- **THEN** no metadata row is created or changed for that key

#### Scenario: Subclass inherits declarations
- **WHEN** a host model extends the package Page model and a key is declared for Pages
- **THEN** the key is stored and read for the host model as well

### Requirement: Invalid declarations are rejected
The system SHALL reject, at boot, a declaration whose key is empty, longer than the metadata key column allows, declared twice for the same entity, or equal to one of the entity's own fillable or translated attributes.

#### Scenario: Duplicate key
- **WHEN** a key is declared twice for Posts
- **THEN** the application reports a configuration error naming the key and the entity

#### Scenario: Key collides with an attribute
- **WHEN** a key named `title` is declared for Pages
- **THEN** the application reports a configuration error naming the key and the entity

### Requirement: Host apps can declare metadata for package entities
The system SHALL let a host app declare metadata for Pages and Posts through the package configuration and from application code, without extending package models, repositories or requests. Host declarations SHALL be applied together with the package's own declarations.

#### Scenario: Declare through configuration
- **WHEN** the host configuration declares an untranslated boolean key for Posts and an editor saves a Post with that field
- **THEN** the value is stored for the Post and returned as a boolean

#### Scenario: Declare from application code
- **WHEN** a host service provider declares a translated key for Pages with a custom validation rule
- **THEN** Page saves validate and store that key as declared

### Requirement: Translated metadata is stored per configured locale
The system SHALL store a translated key's value separately for each configured locale and SHALL reject a submission keyed by a locale that is not configured.

#### Scenario: Per-locale values
- **WHEN** an editor saves different values of a translated key for two configured locales
- **THEN** each locale keeps its own value after reopening the entity

#### Scenario: Unknown locale
- **WHEN** a request submits a translated key with a value keyed by a locale that is not configured
- **THEN** the save is rejected with a validation message and no value is stored for that key

### Requirement: Untranslated metadata has one value per entity
The system SHALL store an untranslated key's value once per entity, independent of locale, and SHALL return that value whichever locale is read.

#### Scenario: Single value
- **WHEN** an editor saves an untranslated key and the entity is then read in two different locales
- **THEN** both reads return the same value

#### Scenario: Locale-keyed submission
- **WHEN** a request submits an untranslated key whose declared type is not a list as values keyed by locale
- **THEN** the save is rejected with a validation message and nothing is stored for that key

### Requirement: Metadata values are validated by their declaration
The system SHALL apply a declaration's value rules to every submitted value of that key, to each locale's value for translated keys, and SHALL reject the whole save when any value fails.

#### Scenario: Value fails its rule
- **WHEN** a key is declared with a maximum length of 60 and an editor submits a longer value
- **THEN** the save is rejected with a validation message for that key and no metadata of the entity changes

### Requirement: Saving leaves omitted metadata unchanged
The system SHALL change only the declared keys, and for translated keys only the locales, present in a save. Values of keys or locales that the save omits SHALL stay as stored. A submitted empty value SHALL be stored as empty.

#### Scenario: Partial save
- **WHEN** an entity has stored values for two declared keys and a save submits only the first
- **THEN** the second key keeps its stored value

#### Scenario: Clear a value
- **WHEN** an editor empties a field for a declared key and saves
- **THEN** reading that key returns no value

### Requirement: Edit forms show stored metadata
The system SHALL fill the entity's edit form with the stored value of every declared key, per locale for translated keys and as a single value for untranslated keys, under a field name equal to the key.

#### Scenario: Reopen the form
- **WHEN** an editor saves a translated and an untranslated key and reopens the entity
- **THEN** the form fields named after each key show the saved values

### Requirement: Revisions and previews include metadata
For entities with revisions, the system SHALL show the declared metadata submitted with a preview, and the metadata stored in a revision when that revision is previewed or restored, keeping stored values for keys the revision does not contain.

#### Scenario: Restore a revision
- **WHEN** an editor saves a declared key, saves it again with a new value, and restores the earlier revision
- **THEN** the restored form shows the earlier value

#### Scenario: Preview unsaved changes
- **WHEN** an editor previews an entity with a changed metadata value before saving
- **THEN** the preview uses the changed value and the stored value is unchanged

### Requirement: Entities expose declared metadata for reading
The system SHALL let site code read a declared key of an entity for a locale, defaulting to the current locale, and all declared keys for a locale at once. Values SHALL be returned in their declared type. Undeclared keys SHALL not be returned. Reading SHALL not query the database again when metadata is already loaded.

#### Scenario: Read a typed value
- **WHEN** an untranslated key is declared as boolean and its stored value is read
- **THEN** a boolean is returned

#### Scenario: Read a missing value
- **WHEN** site code reads a declared key that has no stored value for the locale
- **THEN** no value is returned and no error occurs

#### Scenario: Stale key
- **WHEN** a row exists for a key that is no longer declared
- **THEN** reads do not return it and saves leave the row in place

### Requirement: The package renders no admin fields for metadata
The system SHALL NOT add admin form fields for declared metadata. The developer who declares a key SHALL provide its field, named after the key and marked translated when the key is translated.

#### Scenario: Declared key without a field
- **WHEN** a key is declared but no admin field uses it
- **THEN** the edit form is unchanged and saving the entity leaves the key's stored values unchanged

### Requirement: New entities use the shared metadata table layout
The system SHALL let a new entity type adopt metadata by creating an `{entity}_metadata` table with the same layout as Pages and Posts: a row per entity, locale and key, unique on that triple, with a nullable value, deleted with its entity.

#### Scenario: Delete an entity
- **WHEN** an entity with stored metadata is permanently deleted
- **THEN** its metadata rows are deleted too

#### Scenario: Duplicate row
- **WHEN** a value is saved twice for the same entity, locale and key
- **THEN** one row holds the latest value

### Requirement: Pages and Posts declare SEO metadata
Pages and Posts SHALL declare a translated SEO title and a translated SEO description as metadata, stored under the existing `_seo_title` and `_seo_description` keys so values saved before this change stay readable.

#### Scenario: Existing SEO values
- **WHEN** a Page has SEO values stored before this change
- **THEN** its edit form and the read API return those values unchanged
