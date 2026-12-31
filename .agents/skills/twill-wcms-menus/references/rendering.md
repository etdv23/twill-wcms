# Menu rendering and extension

## Resolving a Menu

```php
use Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver;

$menu = app(MenuResolver::class)->resolve('main-navigation');
$vietnameseMenu = app(MenuResolver::class)->resolve('main-navigation', 'vi');
```

`resolve()` returns `null` for a missing, unpublished or deleted Menu. It defaults to the current locale, and empty translations fall back to `app.fallback_locale`. Results are cached per slug and locale for the current request.

## Resolved fields

The resolver returns immutable read models.

`ResolvedMenu`:

| Field | Description |
| --- | --- |
| `slug` | Stable slug. |
| `title` | Translated title. |
| `locale` | Locale it was resolved in. |
| `items` | Ordered root items. |

`ResolvedMenuItem`:

| Field | Description |
| --- | --- |
| `label` | Translated label. |
| `url` | Resolved URL, or `null`. |
| `target` | `_blank` for new-tab links, otherwise `null`. |
| `rel` | `noopener noreferrer` for new-tab links, otherwise `null`. |
| `iconKey` | Namespaced icon key, or `null`. |
| `children` | Ordered child items. |

The resolver logs unavailable destinations and keeps the item and its children with a `null` URL. Grouping items have a `null` URL by design.

## Rendering markup

The host supplies the menu markup:

```blade
@php($menu = app(\Etdv\Wcms\Twill\Capsules\Menus\Resolution\MenuResolver::class)->resolve('main-navigation'))

@if ($menu)
    <nav aria-label="{{ $menu->title }}">
        @include('partials.menu-items', ['items' => $menu->items])
    </nav>
@endif
```

Use a recursive `partials/menu-items.blade.php`:

```blade
<ul>
    @foreach ($items as $item)
        <li>
            @if ($item->isLink())
                <a href="{{ $item->url }}" @if ($item->target) target="{{ $item->target }}" rel="{{ $item->rel }}" @endif>
                    @if ($item->iconKey)<x-wcms-icon :key="$item->iconKey" class="size-4" />@endif
                    {{ $item->label }}
                </a>
            @else
                <span>{{ $item->label }}</span>
            @endif

            @if ($item->hasChildren())
                @include('partials.menu-items', ['items' => $item->children])
            @endif
        </li>
    @endforeach
</ul>
```

## Linkable modules

Pages and Posts are registered by default. Follow `PageLinkableModule` or `PostLinkableModule` for the `LinkableModule` contract:

- `modelClass()`: the model whose morph class is stored in `linkable_type`.
- `label()`: the label shown in the item browser.
- `moduleName()`: the Twill module whose browser lists entries.
- `eagerLoads()`: relations loaded up front so availability and URL checks do not query per item.
- `isAvailable($model, $locale)`: whether the entry may be linked in this locale.
- `url($model, $locale)`: the entry's URL, called only when the entry is available.

Register your implementation in a host service provider:

```php
use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;

public function boot(LinkableModuleRegistry $linkables): void
{
    $linkables->register(new ArticleLinkableModule);
}
```

Each model class and morph type can be registered only once. Items whose module is unregistered remain in the tree without a URL.
