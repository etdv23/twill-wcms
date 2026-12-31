---
name: twill-wcms-testing
description: Run, write, or debug Twill WCMS Pest and Playwright tests. Use for test database setup, shared Twill fixtures, or browser verification in the package.
---

# Twill WCMS testing

Run package tests from the package root (`packages/twill-wcms` when working from the host).

## Pest

1. Install the package dependencies with `composer install` if needed. Run `composer test -- tests/Feature/Blocks/GridFormTest.php` (substitute the affected test path) or `composer test` for the package suite. The host's `php artisan test` runs a separate suite.
2. For database failures, check that MariaDB is running and the host credentials work. Package feature tests use `RefreshDatabase`. `tests/TestCase.php` requires a database name ending in `_testing` and creates the configured test database if missing. `tests/bootstrap.php` loads the package autoloader first and sets `APP_BASE_PATH` to the host.
3. Reuse `TestCase::twillRequest()` and `actingAsTwillSuperadmin()` for Twill admin requests, and `domElement()` from `tests/Pest.php` for DOM assertions.

Two tests depend on files outside their fixtures:

- `tests/Unit/Package/PackagePublishingTest.php` creates the host's `config/twill-wcms.php` temporarily. Keep that path free in the host.
- `tests/{Unit,Feature}/Menus/MenuDocumentationTest.php` check the [Menu rendering reference](../twill-wcms-menus/references/rendering.md): examples, `LinkableModule` methods, and read-model fields. Update the reference when those contracts change.

## Playwright

1. Install Chromium with `npx playwright install chromium` or set `WCMS_CHROME_PATH` to a local Chromium binary.
2. For tests that drive Vue components, follow the [admin component build steps](../twill-wcms-assets/SKILL.md#admin-vue-components) first so Playwright exercises the current bundle.
3. Run one script with `node tests/<name>.cjs` or the full browser suite with `npm run test:browser`. Each script starts a PHP host server with temporary SQLite and fixtures from `tests/support/*-browser-fixtures.php`.
