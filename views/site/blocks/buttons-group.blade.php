@if ($buttons !== [])
    <div @if ($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}">
        @include('twill-wcms::site.components.button-group', ['buttons' => $buttons, 'justifyClass' => $justifyClass])
    </div>
@endif
