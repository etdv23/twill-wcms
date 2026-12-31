@php
    /**
    * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\AccordionFormField
    */
@endphp

<x-twill::repeater
    type="accordion_item"
    name="accordion_items"
    :max="12"
    :render-for-blocks="true"
/>

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'accordion', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input
                        name="accordion_anchor"
                        label="Anchor"
                        :render-for-blocks="true"
                    />
                    <x-twill::input
                        name="accordion_html_classes"
                        label="Additional HTML classes"
                        :render-for-blocks="true"
                    />
                    <x-twill::select
                        name="accordion_heading_level"
                        label="Item heading level"
                        :render-for-blocks="true"
                        :options="$block->getHeadingLevelOptions()"
                        default="h2"
                    />
                    <x-twill::checkbox
                        name="accordion_output_faq_schema"
                        label="Output FAQ schema"
                        :render-for-blocks="true"
                    />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
