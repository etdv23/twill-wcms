@extends('twill::layouts.form')

@section('contentFields')
    <div style="margin-bottom: 1rem">
    <x-twill::input
        name="slug"
        label="Slug"
        note="Stable lowercase key used by site templates. Changing the title never changes the slug."
        :required="true"
    />
    </div>
    @if ($item->exists ?? false)
        <a17-button
            el="a"
            variant="secondary"
            href="{{ route('twill.menus.menuItems.index', ['menu' => $item->getKey()]) }}"
        >Manage Menu Items</a17-button>
    @endif
@stop
