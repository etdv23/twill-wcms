# package-installation Specification

## Purpose

Define how a host Laravel application installs and customizes the package, covering view resolution and overrides, published assets and configuration, and declared platform requirements, so that hosts can integrate it without conflicts.

## Requirements

### Requirement: Package views are namespaced and overridable
The package SHALL resolve its own views under the `twill-wcms` view namespace. A host application's views with the same unqualified names SHALL NOT replace package views. A host view placed in its vendor override directory for the package SHALL replace the corresponding package view.

#### Scenario: Host has a view with the same name
- **WHEN** a host application defines its own `site.page` or `site.blocks.image` view
- **THEN** the package's preview and block rendering still use the package views, and the host's view is still available under its own name

#### Scenario: Host overrides a package view
- **WHEN** a host places `resources/views/vendor/twill-wcms/site/blocks/image.blade.php`
- **THEN** Image blocks render with the host's override

### Requirement: Package assets publish under the provider-scoped assets tag
The package SHALL publish its compiled assets under the `assets` publish tag, to the public path its views load assets from. Hosts SHALL scope the tag to the package with `--provider`, so that only the package's compiled assets are published.

#### Scenario: Publish package assets
- **WHEN** a host runs `php artisan vendor:publish --provider='Etdv\Wcms\ServiceProvider' --tag=assets --force`
- **THEN** the package's compiled assets and manifest are copied to `public/vendor/etdv/twill-wcms` and nothing else is published

#### Scenario: Generic tag
- **WHEN** a host runs `php artisan vendor:publish --tag=assets` without `--provider`
- **THEN** the package's compiled assets are published together with every other provider's `assets` files, which is why hosts scope the tag with `--provider`

### Requirement: Package configuration is publishable
The package SHALL merge its default configuration under the `twill-wcms` key and SHALL publish it to `config/twill-wcms.php` under the `config` tag, scoped to the package with `--provider`. Published values SHALL override the defaults.

#### Scenario: Override the Post URL prefix
- **WHEN** a host publishes the configuration and sets the Post URL prefix to `news`
- **THEN** Post URLs use the `news` prefix

#### Scenario: Unpublished configuration
- **WHEN** a host has not published the configuration
- **THEN** the package's defaults apply

### Requirement: Platform requirements are declared
The package manifest SHALL declare the minimum PHP version the package code requires, so that installing on an older PHP version fails at dependency resolution rather than at runtime.

#### Scenario: Install on unsupported PHP
- **WHEN** Composer resolves the package for PHP 8.1
- **THEN** resolution fails with a PHP version constraint error

### Requirement: The Page URL prefix is configurable
The package SHALL use `twill-wcms.pages.url_prefix` as the base path for Page permalinks. The default SHALL be an empty prefix, and leading and trailing slashes SHALL be ignored. Twill's permalink display, menu entity links, and resolved rich-text Page links SHALL use that base followed by the Page's localized ancestor and own slug segments. The setting SHALL NOT register public routes or redirects.

#### Scenario: No Page prefix override
- **WHEN** the host omits the Page prefix and a Page has the path `about/team`
- **THEN** the permalink path is `/about/team`

#### Scenario: Set a Page prefix
- **WHEN** the host sets the Page prefix to `/company/` and a Page has the path `about/team`
- **THEN** the Twill permalink display, menu entity link, and resolved rich-text link use the path `/company/about/team`
- **AND** the package registers no public route or redirect for it

#### Scenario: Override just the Page prefix
- **WHEN** the host sets only the Page prefix in `config/twill-wcms.php`
- **THEN** the Post prefix and crop lists retain their package defaults

### Requirement: Default image crop lists are individually overridable
The package SHALL allow the host to override individual crop lists under `twill-wcms.default_crops`. Each supplied list SHALL replace the corresponding package list in full. Omitted lists SHALL retain their package defaults. Image, Banner, and Group SHALL use the resulting lists for their respective image media roles.

#### Scenario: No crop overrides
- **WHEN** the host supplies no crop overrides
- **THEN** Image, Banner, and Group use the package's existing crop lists

#### Scenario: Replace one list
- **WHEN** the host supplies a one-entry list for `default_crops.image_media.flexible`
- **THEN** Image, both Banner image roles, and the Group background image use that one flexible crop without any trailing package entries
- **AND** the `default` and `mobile` lists retain their package values

#### Scenario: Supply an empty list
- **WHEN** the host explicitly supplies an empty list for an image crop list
- **THEN** the resolved package configuration keeps that list empty and retains defaults for omitted lists

#### Scenario: Load cached host configuration
- **WHEN** a host builds the Laravel configuration cache with a partial override and the application boots from that cache
- **THEN** supplied prefixes and crop lists, as well as omitted package defaults, resolve the same way as they do without the cache

### Requirement: Settings section files publish under a package-specific tag
The package SHALL publish its settings section files only under the `twill-wcms-settings` publish tag, into the host folders from which the CMS loads the `site`, `global-metadata` and `contact` settings groups. A host MAY edit the published files to change field labels or add fields. Publishing again without `--force` SHALL NOT overwrite those edits.

#### Scenario: Publish settings sections
- **WHEN** a host runs `php artisan vendor:publish --tag=twill-wcms-settings`
- **THEN** the identity, legal and pages section files are copied to `resources/views/twill/settings/site/`, the seo file to `resources/views/twill/settings/global-metadata/`, and the contact file to `resources/views/twill/settings/contact/`

#### Scenario: Host edits are kept
- **WHEN** a host has edited a published section file and runs the publish command again without `--force`
- **THEN** the edited file is unchanged
