---
name: twill-wcms-static-analysis
description: Resolve PHPStan, Larastan, phpcs, or Pint findings in Twill WCMS. Use when changing capsule migrations, model or repository types, vendor stubs, or analysis and lint configuration.
---

# Twill WCMS static analysis

## PHPStan

Run `composer analyse` from the package root. `phpstan.neon.dist` configures Larastan and the Pest plugin; `tests/support/phpstan-bootstrap.php` boots the host so Larastan can resolve it from the package. Keep `phpstan-baseline.neon` empty.

Trace findings to their source:

- **Columns:** Larastan reads the migrations listed under `databaseMigrationsPath`. Spell out capsule columns explicitly: Twill's `createDefault*TableFields()` helpers hide them from Larastan.
- **Types:** Add missing Twill vendor types to `tests/support/phpstan/stubs/` and register new stubs under `stubFiles`. Declare `@extends ModuleRepository<Model>` on repositories, `@property` on translated model attributes, and full relation generics such as `BelongsTo<Menu, $this>`.
- **Vendor gaps:** Reserve `ignoreErrors` for documented vendor gaps. Group entries by cause and scope a single-file gap by `path`.
- **Intentional type violations:** In tests that deliberately pass invalid types, use `// @phpstan-ignore <identifier> (reason)`. See `tests/Unit/Menus/MenuReadModelsTest.php`.

Rerun `composer analyse` after the fix and check that it reports no errors.

## phpcs and Pint

Run Pint from the host with explicit package paths (`vendor/bin/pint --format agent packages/twill-wcms/<path>`), then run `composer lint` from the package root. `phpcs.xml.dist` follows PSR-12. When a sniff conflicts with Pint's `laravel` preset, keep Pint's output and document the excluded sniff with the name of the Pint rule.
