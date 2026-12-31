@php
    use Etdv\Wcms\Twill\Components\Support\ButtonsGroupData;

    /**
     * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\ButtonsGroupFormField
     */
@endphp

<x-twill::repeater
    type="button"
    :name="ButtonsGroupData::BUTTONS_FIELD"
    label="Buttons"
    :max="ButtonsGroupData::MAX_BUTTONS"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <x-twill::select
                    name="buttons_group_alignment"
                    label="Alignment"
                    :render-for-blocks="true"
                    :options="$block->getAlignmentOptions()"
                    :default="ButtonsGroupData::DEFAULT_ALIGNMENT"
                />
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'buttons_group', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input
                        name="buttons_group_anchor"
                        label="Anchor"
                        :render-for-blocks="true"
                    />
                    <x-twill::input
                        name="buttons_group_html_classes"
                        label="Additional HTML classes"
                        :render-for-blocks="true"
                    />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
