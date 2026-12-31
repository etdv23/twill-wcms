---
name: twill-wcms-assets
description: Build and publish Twill WCMS preview CSS or JavaScript, Tailwind utilities, and admin Vue components. Use when package assets or published files appear stale in the host.
---

# Twill WCMS assets

## Preview CSS and JavaScript

1. For Tailwind changes, put complete utility names in the sources listed in `resources/css/wcms.css`, including utilities selected by PHP.
2. From the package root, run `npm ci` if dependencies need installing, then `npm run build`. Review the changes in the tracked `dist/` directory.
3. From the host, run `php artisan vendor:publish --provider='Etdv\Wcms\ServiceProvider' --tag=assets --force --no-interaction`. Package views read the manifest under `public/vendor/etdv/twill-wcms`; verify the preview against that published build. The host's Vite build handles its own inputs.

## Admin Vue components

From the host, run these in order before checking the editor or running a browser test:

```sh
php artisan vendor:publish --provider='Etdv\Wcms\ServiceProvider' --tag=components --force --no-interaction
php artisan twill:build --no-interaction
```

## Other publish tags

Choose the tag in `registerPublishes()` in `src/ServiceProvider.php` and scope `vendor:publish` to `Etdv\Wcms\ServiceProvider`. Use the README for consumer-facing publish instructions.
