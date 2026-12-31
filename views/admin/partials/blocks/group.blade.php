@php
    /**
    * @var $block \Etdv\Wcms\Twill\Components\BlockFormField\GroupFormField
    */
@endphp

<x-twill::block-editor name="group_items" label="Group items" :exclude-blocks="['group', 'grid', 'grid-column']" :render-for-blocks="true" />

<div style="padding-top: 35px">
    <details>
        <summary>Block settings</summary>
        <a17-tabs :tabs="[{ id: 'layout', label: 'Layout' }, { id: 'background', label: 'Background' }, { id: 'border', label: 'Border' }, { id: 'spacing', label: 'Spacing' }, { id: 'advanced', label: 'Advanced' }]">
            <template slot="layout">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="layout"
                        label="Layout"
                        :render-for-blocks="true"
                        :options="$block->getLayoutOptions()"
                        default="stack"
                    />
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields field-name="layout" field-values="row" :render-for-blocks="true" :keep-alive="true">
                            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                                <x-twill::select
                                    name="gap"
                                    label="Gap"
                                    :render-for-blocks="true"
                                    :options="$block->getSpacingOptions('gap')"
                                    default="gap-6"
                                />
                                <x-twill::select
                                    name="distribution"
                                    label="Distribution"
                                    :render-for-blocks="true"
                                    :options="$block->getDistributionOptions()"
                                    default="start"
                                />
                            </div>
                        </x-twill::formConnectedFields>
                    </div>
                </div>
            </template>
            <template slot="background">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px">
                    <x-twill::select
                        name="group_background_mode"
                        label="Background"
                        :render-for-blocks="true"
                        :options="$block->getBackgroundModeOptions()"
                        default="none"
                    />
                    <x-twill::select
                        name="group_text_theme"
                        label="Text theme"
                        :render-for-blocks="true"
                        :options="$block->getTextThemeOptions()"
                        default="dark"
                    />
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="group_background_mode"
                            field-values="solid"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::color
                                name="group_background_color"
                                label="Background color"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="group_background_mode"
                            field-values="gradient"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::select
                                name="group_gradient_direction"
                                label="Gradient direction"
                                :render-for-blocks="true"
                                :options="$block->getGradientDirectionOptions()"
                                default="top-bottom"
                            />
                            <x-twill::repeater
                                type="gradient-color"
                                name="group_gradient_colors"
                                label="Gradient colors"
                                :max="4"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                    <div style="grid-column: 1 / -1">
                        <x-twill::formConnectedFields
                            field-name="group_background_mode"
                            field-values="image"
                            :render-for-blocks="true"
                            :keep-alive="true"
                        >
                            <x-twill::medias
                                name="group_background_image"
                                label="Background image"
                                :translated="true"
                                :render-for-blocks="true"
                            />
                        </x-twill::formConnectedFields>
                    </div>
                </div>
            </template>
            <template slot="border">
                @include('twill-wcms::admin.partials.fields.border-settings', ['prefix' => 'group', 'block' => $block])
            </template>
            <template slot="spacing">
                @include('twill-wcms::admin.partials.fields.spacing-settings', ['prefix' => 'group', 'block' => $block])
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
