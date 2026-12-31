<div style="margin-top: 1rem">
    <a17-icon-picker
        @if ($renderForBlocks)
            :name="fieldName(@js($fieldName))"
        @else
            name="{{ $fieldName }}"
        @endif
        label="{{ $label }}"
        @if ($note) note="{{ $note }}" @endif
        catalog-url="{{ $catalogUrl }}"
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        in-store="value"
    ></a17-icon-picker>
</div>

@if ($storeValue !== null)
    @push('vuexStore')
        window['{{ config('twill.js_namespace') }}'].STORE.form.fields.push({
        name: @js($fieldName),
        value: @js($storeValue),
        })
    @endpush
@endif
