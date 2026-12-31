<div @if($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}">
    {!! $renderData->renderChildren('grid_items') !!}
</div>
