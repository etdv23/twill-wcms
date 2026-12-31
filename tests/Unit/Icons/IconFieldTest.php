<?php

use Etdv\Wcms\Twill\Components\Fields\IconPicker;

function iconsRenderIconPickerField(): string
{
    return IconPicker::make()
        ->name('icon_key')
        ->label('Menu icon')
        ->note('Optional')
        ->render()
        ->render();
}

it('renders the icon picker field with its configuration', function () {
    expect(iconsRenderIconPickerField())
        ->toContain('<a17-icon-picker')
        ->toContain('name="icon_key"')
        ->toContain('label="Menu icon"')
        ->toContain('note="Optional"')
        ->toContain('catalog-url="'.route('twill.wcms.icons.index').'"')
        ->toContain('in-store="value"');
});

it('loads the icon catalog on demand instead of embedding it', function () {
    expect(iconsRenderIconPickerField())
        ->not->toContain('lucide:')
        ->not->toContain('<svg')
        ->not->toContain('\u003Csvg')
        ->not->toContain(':icons=');
});

it('implements accessible, on-demand picker behavior in the Vue component', function () {
    $component = file_get_contents(dirname(__DIR__, 3).'/resources/assets/js/components/IconPicker.vue');

    expect($component)
        ->toContain('<a17-modal')
        ->toContain('aria-haspopup="dialog"')
        ->toContain('role="listbox"')
        ->toContain('role="option"')
        ->toContain('@keydown="onSearchKeydown"')
        ->toContain('@keydown="onOptionKeydown($event, index)"')
        ->toContain('aria-selected')
        ->toContain(':aria-label="`Clear ${label}`"')
        ->toContain('event.preventDefault()')
        ->toContain('this.$refs.trigger?.focus()')
        ->toContain('fetchCatalog(this.catalogUrl')
        ->toContain('window.setTimeout');
});
