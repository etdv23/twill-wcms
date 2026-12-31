# site-settings Specification

## Purpose

Let administrators manage site-wide identity, SEO defaults, contact details and copyright, and select the home and not-found Pages. Give host templates predictable fallbacks and protect the selected Pages while they are in use.

## Requirements

### Requirement: The package provides three settings groups
The system SHALL offer three settings groups, each shown as its own tab under Settings, in this order: `site` labelled "Site" (sections identity, legal, pages), `global-metadata` labelled "Metadata" (section seo), and `contact` labelled "Contact" (section contact). Each group SHALL be available once the host has published its section files, independently of the others.

#### Scenario: Groups are listed as tabs
- **WHEN** an Admin opens Settings in a host that has published all section files
- **THEN** the tabs Site, Metadata and Contact are shown in that order, and the main Settings link opens the Site tab

#### Scenario: Each tab shows only its own sections
- **WHEN** an Admin opens the Metadata tab
- **THEN** the form shows the seo section and no identity, legal, pages or contact section

#### Scenario: Section files not published
- **WHEN** the host has published none of the section files
- **THEN** the application boots and serves admin and public pages without error, and no Settings entry is listed

#### Scenario: One group not published
- **WHEN** the host has removed the `contact` section folder
- **THEN** the Site and Metadata tabs are listed, the Contact tab is not, and contact details read as empty

### Requirement: Identity settings
The identity section of the Site group SHALL hold a site name (one value for all locales), a tagline (one value per locale), a logo image and a favicon image.

#### Scenario: Site name is shared across locales
- **WHEN** an Admin saves the site name "Acme" while editing in English, and the site is then read in French
- **THEN** the site name is "Acme"

#### Scenario: Tagline is per locale
- **WHEN** an Admin saves an English tagline and a different French tagline
- **THEN** each locale reads its own tagline

### Requirement: SEO default settings
The seo section of the Metadata group SHALL hold a title pattern (one value for all locales), a default meta description (one value per locale), a default share image and a "discourage search engines" switch.

#### Scenario: SEO defaults are saved
- **WHEN** an Admin saves a title pattern, a description, a share image and turns the switch on
- **THEN** each value reads back as saved

### Requirement: Contact settings
The contact section of the Contact group SHALL hold an email address, a phone number, an address (one value per locale) and opening hours (one value per locale). A non-empty email SHALL be a valid email address.

#### Scenario: Invalid email is rejected
- **WHEN** an Admin saves the contact email `not-an-email`
- **THEN** the save fails with a validation error on the email field and no setting changes

### Requirement: Legal settings
The legal section of the Site group SHALL hold a copyright line, with one value for all locales.

#### Scenario: Copyright is shared across locales
- **WHEN** an Admin saves the copyright line `© {year} Acme`
- **THEN** every locale reads the same stored line

### Requirement: Only administrators can manage site settings
The system SHALL let only Twill users with the Admin or Superadmin role see, open or save the Site, Metadata and Contact groups. Other users SHALL NOT see the Settings entry or any of its tabs. A request to open the form or save any of these groups from any other user SHALL be refused with a 403 response, and nothing SHALL be stored.

#### Scenario: Admin can save
- **WHEN** a user with the Admin role saves the Site, Metadata or Contact form
- **THEN** the values are stored

#### Scenario: Publisher cannot open the forms
- **WHEN** a user with the Publisher role requests the Site, Metadata or Contact form
- **THEN** the response is 403

#### Scenario: Publisher cannot save directly
- **WHEN** a user with the Publisher role sends a save request for the Site, Metadata or Contact group
- **THEN** the response is 403 and no value changes

#### Scenario: Entry hidden from non-admins
- **WHEN** a user with the View only role views the admin navigation
- **THEN** no Settings entry or tab is shown

### Requirement: Site name reads with a fallback
The system SHALL return the stored site name. If no name is stored, it SHALL return the application name from configuration.

#### Scenario: No site name stored
- **WHEN** the site name is empty and the application name is "Example"
- **THEN** the site name reads as "Example"

### Requirement: Copyright line fills in the current year
The system SHALL return the copyright line with every `{year}` token replaced by the current year. If no line is stored, it SHALL return no copyright line.

#### Scenario: Year token
- **WHEN** the stored line is `© {year} Acme` and the current year is 2026
- **THEN** the copyright line reads `© 2026 Acme`

#### Scenario: Empty line
- **WHEN** no copyright line is stored
- **THEN** no copyright line is returned

### Requirement: Translated settings fall back to the fallback locale
The system SHALL return a translated setting in the current locale. If that locale has no value, it SHALL return the value for the configured fallback locale.

#### Scenario: Missing French tagline
- **WHEN** only an English tagline is stored, English is the fallback locale, and the site is read in French
- **THEN** the tagline reads as the English value

### Requirement: Page SEO metadata falls back to the site defaults
For a Page or Post, the system SHALL use the first available value in this order. Title: the entity's SEO title, then its title. Description: the entity's SEO description, then its excerpt, then the site default description. Share image: the entity's SEO image, then the site default share image. The document title SHALL be formatted by the title pattern, where `{title}` is the entity title and `{site}` is the site name. With no pattern, it SHALL be `{title} | {site}`.

#### Scenario: Description falls back to the site default
- **WHEN** a Page has no SEO description and no excerpt, and a site default description is stored
- **THEN** the Page's meta description is the site default description

#### Scenario: Share image falls back to the site default
- **WHEN** a Post has no SEO image and a site default share image is stored
- **THEN** the Post's share image is the site default share image

#### Scenario: Title pattern applies
- **WHEN** the title pattern is `{title} — {site}`, the site name is "Acme" and a Page's title is "About"
- **THEN** the document title is `About — Acme`

#### Scenario: No pattern
- **WHEN** no title pattern is stored, the site name is "Acme" and a Page's title is "About"
- **THEN** the document title is `About | Acme`

### Requirement: Discouraging search engines marks every public page noindex
When the "discourage search engines" switch is on, the system SHALL mark every public page as not to be indexed or followed. When it is off, the system SHALL add no such directive.

#### Scenario: Switch on
- **WHEN** the switch is on and a visitor requests any public page
- **THEN** the response carries a robots directive of `noindex, nofollow`

#### Scenario: Switch off
- **WHEN** the switch is off and a visitor requests a public page
- **THEN** the response carries no `noindex` directive

### Requirement: Saved settings take effect on the next request
The system SHALL make a saved value visible to the next public request without a cache clear or deploy. Within one request, settings SHALL be read from storage at most once.

#### Scenario: Change is visible immediately
- **WHEN** an Admin changes the site name and then a visitor loads a public page
- **THEN** the page shows the new site name

#### Scenario: Reads within one request
- **WHEN** a public page reads the site name, tagline and copyright line in one request
- **THEN** the settings are loaded from the database once for that request

### Requirement: Administrators choose the home page and the not-found page
The pages section of the Site settings group SHALL let an Admin pick at most one Page as the home page and at most one Page as the not-found page. Each picker SHALL offer only Pages. Either picker MAY be left empty.

#### Scenario: Pick a home page
- **WHEN** an Admin picks the Page "Welcome" as the home page and saves
- **THEN** "Welcome" is the configured home page

#### Scenario: Only one Page per picker
- **WHEN** an Admin tries to add a second Page to the home page picker
- **THEN** the picker keeps a single Page

### Requirement: The site root shows the configured home page
The system SHALL render the configured home page at `/` when it is published and visible in the current locale. If no home page is configured, the system SHALL use the root Page with the slug `home`. If neither exists or is public, `/` SHALL still respond successfully, without Page content.

#### Scenario: Configured home page
- **WHEN** "Welcome" is configured as the home page and is published
- **THEN** a request for `/` renders "Welcome"

#### Scenario: Nothing configured
- **WHEN** no home page is configured and a published root Page with the slug `home` exists
- **THEN** a request for `/` renders that Page

#### Scenario: Configured page not public
- **WHEN** the configured home page is not visible in the current locale
- **THEN** a request for `/` responds successfully without that Page's content

### Requirement: The home page has one public URL
A request for the configured home page's own permalink SHALL be permanently redirected to `/`. The home page's canonical URL SHALL be `/`.

#### Scenario: Visit the home page by its slug
- **WHEN** "Welcome" with permalink `/welcome` is the configured home page and a visitor requests `/welcome`
- **THEN** the response is a 301 redirect to `/`

#### Scenario: Canonical URL
- **WHEN** a visitor loads `/` showing the configured home page
- **THEN** the page's canonical URL is the site root

### Requirement: Unknown URLs show the configured not-found page
When a public request results in "not found", the system SHALL respond with status 404 and render the configured not-found page's content if it is published and visible in the current locale. Otherwise it SHALL render the default not-found view. The not-found page's own permalink SHALL also respond with status 404.

#### Scenario: Configured not-found page
- **WHEN** "Lost?" is configured as the not-found page and a visitor requests `/does-not-exist`
- **THEN** the response status is 404 and the body shows "Lost?"

#### Scenario: No not-found page configured
- **WHEN** no not-found page is configured and a visitor requests `/does-not-exist`
- **THEN** the response status is 404 with the default not-found view

#### Scenario: Not-found page requested directly
- **WHEN** a visitor requests the permalink of the configured not-found page
- **THEN** the response status is 404

#### Scenario: Admin and JSON requests unaffected
- **WHEN** a request under the Twill admin path or a request expecting JSON results in "not found"
- **THEN** the configured not-found page is not rendered

### Requirement: A Page in use as home or not-found page cannot be unpublished or deleted
The system SHALL refuse to unpublish or delete a Page that is configured as the home page or the not-found page, with a message naming the role it fills. Clearing or changing the setting SHALL remove this protection.

#### Scenario: Unpublish the home page
- **WHEN** an editor unpublishes the configured home page from its form or from the listing
- **THEN** the action is refused with a message saying the Page is the site's home page, and the Page stays published

#### Scenario: Delete the not-found page
- **WHEN** an editor deletes the configured not-found page
- **THEN** the deletion is refused with a message saying the Page is the site's not-found page, and the Page still exists

#### Scenario: Protection removed after reassignment
- **WHEN** an Admin configures another Page as the home page and an editor then unpublishes the previous home page
- **THEN** the previous home page is unpublished
