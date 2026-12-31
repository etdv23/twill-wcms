{{-- The title link stretches over the whole card, so it stays the card's only link. --}}
<article class="wcms-post-card relative flex h-full flex-col overflow-hidden rounded-lg bg-white text-neutral-700 shadow-md transition-shadow duration-150 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-600 hover:shadow-lg motion-reduce:transition-none dark:bg-body-dark dark:text-neutral-200">
    @if ($post['image'])
        <img src="{{ $post['image'] }}" alt="{{ $post['imageAlt'] }}" class="m-0 block aspect-video w-full object-cover" loading="lazy">
    @endif

    <div class="flex flex-1 flex-col gap-2 p-6">
        @if ($post['date'])
            <time datetime="{{ $post['date']->toAtomString() }}" class="text-sm text-neutral-500 dark:text-neutral-400">{{ $post['date']->translatedFormat('j F Y') }}</time>
        @endif
        <h{{ $headingLevel }} class="m-0 text-xl font-medium leading-tight text-neutral-900 dark:text-white">
            <a href="{{ $post['url'] }}" class="text-inherit no-underline after:absolute after:inset-0 after:content-[''] focus:outline-none">{{ $post['title'] }}</a>
        </h{{ $headingLevel }}>
        @if ($post['excerpt'])
            <p class="m-0 text-base">{{ $post['excerpt'] }}</p>
        @endif
    </div>
</article>
