@php
    /**
     * @var string $prefix
     * @var object $block
     */
@endphp

<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
    <x-twill::select
        :name="$prefix . '_border_style'"
        label="Style"
        :render-for-blocks="true"
        :options="$block->getBorderStyleOptions()"
        default="none"
    />
    <x-twill::select
        :name="$prefix . '_border_radius'"
        label="Radius"
        :render-for-blocks="true"
        :options="$block->getBorderRadiusOptions()"
        default="none"
    />
    <div style="grid-column: 1 / -1">
        <x-twill::formConnectedFields
            :field-name="$prefix . '_border_style'"
            field-values="none"
            :is-equal="false"
            :render-for-blocks="true"
            :keep-alive="true"
        >
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                <x-twill::select
                    :name="$prefix . '_border_width'"
                    label="Width"
                    :render-for-blocks="true"
                    :options="$block->getBorderWidthOptions()"
                    default="1"
                />
                <x-twill::color
                    :name="$prefix . '_border_color'"
                    label="Color"
                    :render-for-blocks="true"
                />
            </div>
        </x-twill::formConnectedFields>
    </div>
</div>
