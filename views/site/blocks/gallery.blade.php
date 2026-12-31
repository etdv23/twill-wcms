<div @if ($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}" data-lightbox-group="{{ $instanceId }}">
    @if ($title)
        <h2 class="mb-4 text-2xl font-semibold">{{ $title }}</h2>
    @endif
    @if ($description)
        <div class="prose mb-6 max-w-none">{!! $description !!}</div>
    @endif

    @if ($images)
        @if ($presentation === 'carousel')
            <div id="{{ $instanceId }}" class="relative" data-twe-carousel-init>
                @if ($showIndicators)
                    <div class="absolute bottom-0 left-1/2 z-[2] mb-4 flex -translate-x-1/2 list-none justify-center rounded-full bg-black/50 px-2 py-0" data-twe-carousel-indicators>
                        @foreach ($images as $image)
                            <button
                                type="button"
                                data-twe-target="#{{ $instanceId }}"
                                data-twe-slide-to="{{ $loop->index }}"
                                @if ($loop->first) data-twe-carousel-active aria-current="true" @endif
                                class="mx-[3px] box-content h-[3px] w-[30px] flex-initial cursor-pointer border-0 border-y-[10px] border-solid border-transparent bg-white bg-clip-padding p-0 -indent-[999px] opacity-50 transition-opacity duration-[600ms] ease-[cubic-bezier(0.25,0.1,0.25,1.0)] motion-reduce:transition-none"
                                aria-label="Slide {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                @endif

                {{-- Keep a fixed slide height across images with different aspect ratios. --}}
                <div class="relative aspect-video w-full overflow-hidden bg-neutral-100 after:clear-both after:block after:content-[''] dark:bg-neutral-800">
                    @foreach ($images as $image)
                        <div
                            class="relative float-left -mr-[100%] h-full w-full transition-transform duration-[600ms] ease-in-out motion-reduce:transition-none @if (! $loop->first) hidden @endif"
                            data-twe-carousel-item
                            @if ($loop->first) data-twe-carousel-active @endif>
                            <img
                                src="{{ $image['src'] }}"
                                alt="{{ $image['alt'] }}"
                                class="block h-full w-full object-contain"
                                @if ($image['width']) width="{{ $image['width'] }}" @endif
                                @if ($image['height']) height="{{ $image['height'] }}" @endif
                                @unless ($loop->first) loading="lazy" @endunless
                                data-lightbox="{{ $image['full'] }}">
                            @if ($image['caption'])
                                <div class="absolute inset-x-[15%] bottom-5 hidden py-5 text-center text-white md:block">
                                    <p>{{ $image['caption'] }}</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($showControls)
                    <button
                        class="absolute left-4 top-1/2 z-[1] flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border-0 bg-black/50 p-0 text-lg leading-none text-white transition-colors duration-150 hover:bg-black/70 focus:outline-none focus-visible:bg-black/70 focus-visible:ring-2 focus-visible:ring-white motion-reduce:transition-none"
                        type="button"
                        data-twe-target="#{{ $instanceId }}"
                        data-twe-slide="prev">
                        <span aria-hidden="true">&#10094;</span>
                        <span class="!absolute !-m-px !h-px !w-px !overflow-hidden !whitespace-nowrap !border-0 !p-0 ![clip:rect(0,0,0,0)]">Previous</span>
                    </button>
                    <button
                        class="absolute right-4 top-1/2 z-[1] flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border-0 bg-black/50 p-0 text-lg leading-none text-white transition-colors duration-150 hover:bg-black/70 focus:outline-none focus-visible:bg-black/70 focus-visible:ring-2 focus-visible:ring-white motion-reduce:transition-none"
                        type="button"
                        data-twe-target="#{{ $instanceId }}"
                        data-twe-slide="next">
                        <span aria-hidden="true">&#10095;</span>
                        <span class="!absolute !-m-px !h-px !w-px !overflow-hidden !whitespace-nowrap !border-0 !p-0 ![clip:rect(0,0,0,0)]">Next</span>
                    </button>
                @endif
            </div>
        @else
            <ul class="grid list-none grid-cols-2 gap-2 p-0 md:grid-cols-3 md:gap-4">
                @foreach ($images as $image)
                    <li>
                        @if ($image['caption'])
                            <figure class="m-0">
                                <img
                                    src="{{ $image['src'] }}"
                                    alt="{{ $image['alt'] }}"
                                    class="block h-full w-full rounded-lg object-cover object-center"
                                    @if ($image['width']) width="{{ $image['width'] }}" @endif
                                    @if ($image['height']) height="{{ $image['height'] }}" @endif
                                    loading="lazy"
                                    data-lightbox="{{ $image['full'] }}">
                                <figcaption class="mt-1 text-sm">{{ $image['caption'] }}</figcaption>
                            </figure>
                        @else
                            <img
                                src="{{ $image['src'] }}"
                                alt="{{ $image['alt'] }}"
                                class="block h-full w-full rounded-lg object-cover object-center"
                                @if ($image['width']) width="{{ $image['width'] }}" @endif
                                @if ($image['height']) height="{{ $image['height'] }}" @endif
                                loading="lazy"
                                data-lightbox="{{ $image['full'] }}">
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
