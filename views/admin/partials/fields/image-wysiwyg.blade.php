<a17-locale
    type="a17-enhanced-wysiwyg"
    :attributes="{
        label: '{{ $label }}',
        {!! $formFieldName(true) !!},
        @unless($renderForBlocks || $renderForModal) saveEditsImmediately: true, @endunless
        @if ($note) note: '{{ $note }}', @endif
        @if ($required) required: true, @endif
        @if ($options) options: {!! e(json_encode($options)) !!}, @endif
        @if ($placeholder) placeholder: '{{ addslashes($placeholder) }}', @endif
        @if ($direction) direction: '{{ $direction }}', @endif
        @if ($maxlength) maxlength: {{ $maxlength }}, @endif
        @if ($hideCounter) showCounter: false, @endif
        @if ($disabled) disabled: true, @endif
        @if ($readOnly) readonly: true, @endif
        @if ($editSource) editSource: true, @endif
        @if ($inModal) inModal: true, @endif
        @if ($limitHeight) limitHeight: true, @endif
        @if ($endpoints) browserEndpoints: {!! e(json_encode($endpoints)) !!}, @endif
        @if ($classList) classList: {!! e(json_encode($classList)) !!}, @endif
        @if ($default)
            initialValue: '{{ $default }}',
            hasDefaultStore: true,
        @endif
        inStore: 'value'
    }"
></a17-locale>

@unless($renderForBlocks || $renderForModal)
    @push('vuexStore')
        @include('twill::partials.form.utils._translatable_input_store')
    @endpush
@endunless
