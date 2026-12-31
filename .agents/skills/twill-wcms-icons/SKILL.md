---
name: twill-wcms-icons
description: Add an IconPicker to a Twill WCMS form, render a stored icon in Blade, or register an icon collection.
---

# Twill WCMS icons

1. In a PHP form, use `Etdv\Wcms\Twill\Components\Fields\IconPicker::make()->name('icon_key')->label('Icon')`. In block partials use `renderForBlocks()->render()` as in `views/admin/partials/fields/button.blade.php`. Validate non-empty selections against `IconRegistry`; see `RegisteredIconKey` in the Menu item request.
2. Store a namespaced key (`lucide:house`) in `icon_key`. Resolve it through the registry so SVG comes only from developer-registered Blade icons. Lucide is registered by default.
3. Render `<x-wcms-icon :key="$iconKey" class="size-5" />` when the key is present. The component defaults to decorative; provide `label` when the icon itself conveys meaning. Unknown or unavailable icons log a warning and emit no markup.
4. To extend the catalogue, implement `Etdv\Wcms\Icons\IconCollection` and register it with `IconRegistry::register()` from the host provider's `boot()`. Use `LucideIconCollection` and `IconDefinition` as references. Verify the key appears in the picker, saves as a string, reloads, and renders using the registered Blade icon.
