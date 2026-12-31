@if ($shouldRender)
    <section
        @if ($anchor) id="{{ $anchor }}" @endif
        class="{{ $sectionClasses }} {{ $presetClasses }}"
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

        <div class="{{ $containerClasses }}">
            <div class="{{ $layoutClasses }} w-full">
                <div class="{{ $contentClasses }}">
                    @if ($surtitle !== '')
                        <p class="text-sm font-semibold uppercase tracking-wider">{{ $surtitle }}</p>
                    @endif

                    @if ($title !== '')
                        <{{ $heading }} class="{{ $titleClasses }}">{{ $title }}</{{ $heading }}>
                    @endif

                    @if ($subtitle !== '')
                        <p class="{{ $subtitleClasses }}">{{ $subtitle }}</p>
                    @endif

                    @if ($hasDescription)
                        <div class="prose max-w-none {{ $theme === 'light' ? 'prose-invert' : '' }}">
                            {!! $description !!}
                        </div>
                    @endif

                    @include('twill-wcms::site.components.button-group', ['buttons' => $buttons])
                </div>

                @if ($hasSideImage)
                    <img
                        src="{{ $sideImage['source'] }}"
                        alt="{{ $sideImage['alt'] }}"
                        class="{{ $imageClasses }}"
                    >
                @endif
            </div>
        </div>
    </section>
@endif
