@if ($frame !== null)
    <div @if ($anchor) id="{{ $anchor }}" @endif class="{{ $classes }}">
        <div style="text-align: {{ $alignment }}">
            {{-- The attribute encoder also escapes the child document's markup for the outer srcdoc attribute. --}}
            <iframe{!! \Etdv\Wcms\Twill\Components\Support\EmbedSnippet::attributes($frame) !!}></iframe>
        </div>
    </div>
@endif
