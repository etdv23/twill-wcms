<div class="{{ $wrapperClasses }}">
    @if ($hasImage)
        @if ($hasCaption)
            <figure class="{{ $figureClasses }}">
                <img src="{{ $imageSource }}" alt="{{ $imageAlt }}" class="{{ $imageClasses }}" @if ($imageStyle) style="{{ $imageStyle }}" @endif>
                <figcaption class="text-center italic">{!! $caption !!}</figcaption>
            </figure>
        @else
            <img src="{{ $imageSource }}" alt="{{ $imageAlt }}" class="{{ $imageClasses }}" @if ($imageStyle) style="{{ $imageStyle }}" @endif>
        @endif
    @endif
</div>
