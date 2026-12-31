# Twill WCMS

Reusable Pages, Posts, Menus, content blocks, and icons for Twill 3.
Although this package has some templates for blocks, you still need to implement your own front-end routes and views.

## Installation

Start with a Laravel application running PHP 8.2+ and Twill 3.5.3+ within
their respective 8.x and 3.x series. Use a maintained Laravel version supported
by your Twill version. The Twill admin build requires Node.js and npm.

```sh
composer require etdv/twill-wcms:^0.1
php artisan migrate
php artisan vendor:publish --provider='Etdv\Wcms\ServiceProvider' --tag=assets --tag=config --tag=components --tag=twill-wcms-settings
php artisan twill:build
```

| Tag | Publishes |
|---|---|
| `assets` | Compiled preview CSS/JS to `public/vendor/etdv/twill-wcms` |
| `config` | `config/twill-wcms.php`, for overriding defaults |
| `views-site` | Previews and site block templates to `resources/views/vendor/twill-wcms/site` |
| `views-admin` | Admin Blade views to `resources/views/vendor/twill-wcms/admin` |
| `components` | Vue components to `twill.vendor_components_resource_path` |
| `twill-wcms-settings` | Settings sections to `resources/views/twill/settings/{site,global-metadata,contact}` |

### Demo content

```sh
php artisan db:seed --class='Etdv\Wcms\Database\Seeders\DemoSeeder'
```

The seeder creates example Pages, Posts, and `main` and `footer` Menus.

## Features

- **Pages and Posts:** Edit multilingual content in Twill, with previews and
  revisions. Organize Posts with nested categories and translated tags.
- **Content blocks:** Build layouts with grids, groups, banners, buttons,
  accordions, images, galleries, rich text, embeds, and post listings.
- **Templates and metadata:** Choose contained, full-width, or blank layouts
  for Pages and Posts, and add typed fields for SEO or other custom data.
- **Menus and icons:** Build localized, nested navigation with custom URLs or
  links to content. Pick Lucide icons in Twill or register your own collection.
- **Site settings:** Manage branding, contact details, SEO defaults, and the
  Pages used for the home and 404 screens.

## Development

Tests boot the host application. Run these checks from the package directory:

- <a name="php-tests"></a>`composer test` ([Pest setup](.agents/skills/twill-wcms-testing/SKILL.md#pest))
- <a name="code-style-and-static-analysis"></a>`composer lint` and `composer analyse` ([style and analysis](.agents/skills/twill-wcms-static-analysis/SKILL.md))
- <a name="browser-tests"></a>`npm run test:browser` ([Playwright setup](.agents/skills/twill-wcms-testing/SKILL.md#playwright))
- <a name="assets"></a>`npm run build` ([build and publish assets](.agents/skills/twill-wcms-assets/SKILL.md))

See [agent rules](AGENTS.md) for repository conventions and
[OpenSpec](openspec/specs/) for behaviour contracts.

## License

Twill WCMS is licensed under the [Apache License 2.0](LICENSE).
The bundled preview assets include [third-party license notices](dist/THIRD-PARTY-NOTICES.txt).
