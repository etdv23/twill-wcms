@if ($posts !== [])
    <div @if ($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}">
        @if ($title)
            <h2 class="mb-4 text-2xl font-semibold">{{ $title }}</h2>
        @endif
        @if ($description)
            <div class="prose mb-6 max-w-none">{!! $description !!}</div>
        @endif

        <ul class="{{ $listClasses }}">
            @foreach ($posts as $post)
                <li>
                    @include('twill-wcms::site.components.post-card', ['post' => $post, 'headingLevel' => $headingLevel])
                </li>
            @endforeach
        </ul>
    </div>
@endif
