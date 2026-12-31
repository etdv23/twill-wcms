@if ($buttons !== [])
    <div class="wcms-button-group flex flex-wrap gap-3 {{ $justifyClass ?? '' }}">
        @foreach ($buttons as $button)
            <a
                href="{{ $button['url'] }}"
                class="{{ $button['classes'] }}"
                @if ($button['target']) target="{{ $button['target'] }}" @endif
                @if ($button['rel']) rel="{{ $button['rel'] }}" @endif
            >@if ($button['icon'] && $button['iconPosition'] === 'left')<x-wcms-icon :key="$button['icon']" class="size-4 shrink-0" />@endif{{ $button['label'] }}@if ($button['icon'] && $button['iconPosition'] === 'right')<x-wcms-icon :key="$button['icon']" class="size-4 shrink-0" />@endif</a>
        @endforeach
    </div>
@endif
