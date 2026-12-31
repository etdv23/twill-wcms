<div
    @if ($anchor) id="{{ $anchor }}" @endif
    class="{{ $sectionClasses }}"
    @if ($sectionStyle) style="{{ $sectionStyle }}" @endif
>
    @if ($hasBackground)
        <div
            aria-hidden="true"
            class="absolute inset-0 -z-20 bg-cover bg-center"
            style="{{ $backgroundStyle }}"
        ></div>
        @if ($hasBackgroundImage)
            <div aria-hidden="true" class="absolute inset-0 -z-10 bg-black/30"></div>
        @endif
    @endif

    <div class="{{ $contentClasses }}">
        {!! $renderData->renderChildren('group_items') !!}
    </div>
</div>
