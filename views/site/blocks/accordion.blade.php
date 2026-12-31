<div @if ($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}">
    <div id="{{ $groupId }}">
        @foreach ($items as $item)
            <div class="rounded-none border border-e-0 border-s-0 border-t-0 border-neutral-200 bg-white dark:border-neutral-600 dark:bg-body-dark">
                <{{ $heading }} id="{{ $groupId }}-heading-{{ $loop->iteration }}">
                    <button type="button" class="flex w-full items-center justify-between px-5 py-4 text-left font-semibold"
                            data-twe-collapse-init @if (! $loop->first) data-twe-collapse-collapsed @endif
                            data-twe-target="#{{ $groupId }}-panel-{{ $loop->iteration }}"
                            aria-controls="{{ $groupId }}-panel-{{ $loop->iteration }}"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $item->block->translatedInput('accordion_item_title') }}
                        <span aria-hidden="true">&#9662;</span>
                    </button>
                </{{ $heading }}>
                <div id="{{ $groupId }}-panel-{{ $loop->iteration }}" data-twe-collapse-item
                     @if ($loop->first) data-twe-collapse-show @else class="hidden" @endif
                     aria-labelledby="{{ $groupId }}-heading-{{ $loop->iteration }}" data-twe-parent="#{{ $groupId }}">
                    <div class="prose px-5 py-4">{!! $item->block->translatedWysiwyg('accordion_item_content') !!}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
