@php
/**
* @var $block \Etdv\Wcms\Twill\Components\BlockFormField\GridColumnFormField
*/
@endphp

<x-twill::block-editor name="grid_column_items" label="Column items" :exclude-blocks="['grid', 'grid-column']" :render-for-blocks="true" />

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'span', label: 'Span' }, { id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="span">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="mobile_span"
                        label="Mobile span"
                        :render-for-blocks="true"
                        :options="$block->getSpanOptions('mobile')"
                        :default="$block->getSpanDefault('mobile')"
                    />
                    <x-twill::select
                        name="tablet_span"
                        label="Tablet span"
                        :render-for-blocks="true"
                        :options="$block->getSpanOptions('tablet')"
                        :default="$block->getSpanDefault('tablet')"
                    />
                    <x-twill::select
                        name="desktop_span"
                        label="Desktop span"
                        :render-for-blocks="true"
                        :options="$block->getSpanOptions('desktop')"
                        :default="$block->getSpanDefault('desktop')"
                    />
                </div>
            </template>
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="alignment"
                        label="Vertical alignment"
                        :render-for-blocks="true"
                        :options="$block->getColumnAlignmentOptions()"
                        default="inherit"
                    />
                </div>
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'grid_column', 'block' => $block])
            </template>
            <template slot="advanced">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::input label="Anchor" name="anchor" :render-for-blocks="true" />
                    <x-twill::input label="Classes" name="html_classes" :render-for-blocks="true" />
                </div>
            </template>
        </a17-tabs>
    </details>
</div>
