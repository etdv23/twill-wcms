@php
/**
* @var $block \Etdv\Wcms\Twill\Components\BlockFormField\GridFormField
*/
@endphp

<x-twill::block-editor name="grid_items" label="Grid columns" :blocks="['grid-column']" :render-for-blocks="true" />

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'columns', label: 'Columns' }, { id: 'layout', label: 'Layout' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="columns">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="mobile_columns"
                        label="Mobile columns"
                        :render-for-blocks="true"
                        :options="$block->getColumnOptions('mobile')"
                        :default="$block->getColumnDefault('mobile')"
                    />
                    <x-twill::select
                        name="tablet_columns"
                        label="Tablet columns"
                        :render-for-blocks="true"
                        :options="$block->getColumnOptions('tablet')"
                        :default="$block->getColumnDefault('tablet')"
                    />
                    <x-twill::select
                        name="desktop_columns"
                        label="Desktop columns"
                        :render-for-blocks="true"
                        :options="$block->getColumnOptions('desktop')"
                        :default="$block->getColumnDefault('desktop')"
                    />
                </div>
            </template>
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="gap"
                        label="Gap"
                        :render-for-blocks="true"
                        :options="$block->getSpacingOptions('gap')"
                        default="gap-6"
                    />
                    <x-twill::select
                        name="alignment"
                        label="Vertical alignment"
                        :render-for-blocks="true"
                        :options="$block->getAlignmentOptions()"
                        default="stretch"
                    />
                </div>
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'grid', 'block' => $block])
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
