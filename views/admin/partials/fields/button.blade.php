@php
    use Etdv\Wcms\Twill\Capsules\Menus\Linkables\LinkableModuleRegistry;
    use Etdv\Wcms\Twill\Capsules\Menus\Values\DestinationType;
    use Etdv\Wcms\Twill\Components\Fields\IconPicker;
    use Etdv\Wcms\Twill\Components\Support\BlockPresentation;
    use Etdv\Wcms\Twill\Components\Support\ButtonGroup;
@endphp

<x-twill::input
    name="label"
    label="Label"
    :translated="true"
    :render-for-blocks="true"
/>

<x-twill::radios
    name="destination_type"
    label="Destination"
    :inline="true"
    :options="BlockPresentation::options(ButtonGroup::DESTINATIONS)"
    :default="DestinationType::Url->value"
    :render-for-blocks="true"
/>

<x-twill::formConnectedFields
    field-name="destination_type"
    :field-values="DestinationType::Url->value"
    :render-for-blocks="true"
    :keep-alive="true"
>
    <x-twill::input
        name="url"
        label="URL"
        note="Relative path, fragment, http(s), mailto:, or tel: link"
        :translated="true"
        :render-for-blocks="true"
    />
</x-twill::formConnectedFields>

{{-- Twill's browser field shows no validation message inside a block, so an input frame around it does. --}}
<x-twill::formConnectedFields
    field-name="destination_type"
    :field-values="DestinationType::Entity->value"
    :render-for-blocks="true"
    :keep-alive="true"
>
    <a17-inputframe :name="fieldName('{{ ButtonGroup::LINKABLES_FIELD }}')">
        <x-twill::browser
            :name="ButtonGroup::LINKABLES_FIELD"
            label="Content"
            note="The button is hidden while this content is unavailable"
            :endpoints="app(LinkableModuleRegistry::class)->browserEndpoints()"
            :max="1"
            :render-for-blocks="true"
        />
    </a17-inputframe>
</x-twill::formConnectedFields>

<x-twill::checkbox
    name="open_in_new_tab"
    label="Open in new tab"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Button settings</summary>
        <a17-tabs :tabs="[{ id: 'style', label: 'Style' }, { id: 'icon', label: 'Icon' }]">
            <template slot="style">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="style"
                        label="Style"
                        :options="BlockPresentation::options(ButtonGroup::STYLES)"
                        :default="ButtonGroup::DEFAULT_STYLE"
                        :render-for-blocks="true"
                    />
                    <x-twill::formConnectedFields
                        field-name="style"
                        :field-values="ButtonGroup::ROUNDED_STYLES"
                        :render-for-blocks="true"
                        :keep-alive="true"
                    >
                        <x-twill::select
                            name="radius"
                            label="Radius"
                            :options="BlockPresentation::options(ButtonGroup::RADII)"
                            :default="ButtonGroup::DEFAULT_RADIUS"
                            :render-for-blocks="true"
                        />
                    </x-twill::formConnectedFields>
                </div>
            </template>
            <template slot="icon">
                <a17-inputframe :name="fieldName('icon_key')">
                    {!! IconPicker::make()->name('icon_key')->label('Icon')->renderForBlocks()->render() !!}
                </a17-inputframe>

                <x-twill::radios
                    name="icon_position"
                    label="Icon position"
                    :inline="true"
                    :options="BlockPresentation::options(ButtonGroup::ICON_POSITIONS)"
                    default="left"
                    :render-for-blocks="true"
                />
            </template>
        </a17-tabs>
    </details>
</div>
